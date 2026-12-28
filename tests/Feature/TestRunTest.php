<?php

namespace Tests\Feature;

use App\Jobs\RunTestsJob;
use App\Models\Component;
use App\Models\TestCase as TestCaseModel;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TestRunTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_starting_a_run_requires_at_least_one_approved_test_case(): void
    {
        Queue::fake();

        $component = Component::factory()->create();
        TestCaseModel::factory()->count(2)->draft()->create(['component_id' => $component->id]);

        $this->postJson("/api/components/{$component->id}/runs")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['run']);

        $this->assertDatabaseCount('test_runs', 0);
        Queue::assertNothingPushed();
    }

    public function test_starting_a_run_queues_a_job_and_returns_the_queued_run(): void
    {
        Queue::fake();

        $component = Component::factory()->create();
        TestCaseModel::factory()->count(2)->approved()->create(['component_id' => $component->id]);
        TestCaseModel::factory()->draft()->create(['component_id' => $component->id]);

        $response = $this->postJson("/api/components/{$component->id}/runs");

        $response
            ->assertCreated()
            ->assertJsonPath('component_id', $component->id)
            ->assertJsonPath('status', TestRun::STATUS_QUEUED)
            ->assertJsonPath('passed_count', 0)
            ->assertJsonPath('failed_count', 0);

        $runId = $response->json('id');

        Queue::assertPushed(
            RunTestsJob::class,
            fn (RunTestsJob $job): bool => $job->testRunId === $runId,
        );

        $this->getJson("/api/runs/{$runId}")
            ->assertOk()
            ->assertJsonPath('status', TestRun::STATUS_QUEUED);
    }

    public function test_the_job_tests_only_approved_test_cases_and_records_the_result(): void
    {
        Sleep::fake();

        $component = Component::factory()->create();
        TestCaseModel::factory()->count(3)->approved()->create(['component_id' => $component->id]);
        TestCaseModel::factory()->count(2)->draft()->create(['component_id' => $component->id]);
        TestCaseModel::factory()->rejected()->create(['component_id' => $component->id]);

        $run = TestRun::factory()->create(['component_id' => $component->id]);

        (new RunTestsJob($run->id))->handle();

        $run->refresh();

        $this->assertContains($run->status, TestRun::FINISHED_STATUSES);
        $this->assertSame(3, $run->passed_count + $run->failed_count);
        $this->assertSame($run->failed_count > 0, $run->status === TestRun::STATUS_FAILED);
        $this->assertNotNull($run->started_at);
        $this->assertNotNull($run->finished_at);
        Sleep::assertSleptTimes(3);
    }

    public function test_the_job_marks_a_run_as_failed_when_no_approved_test_cases_remain(): void
    {
        $component = Component::factory()->create();
        $run = TestRun::factory()->create(['component_id' => $component->id]);

        (new RunTestsJob($run->id))->handle();

        $run->refresh();

        $this->assertSame(TestRun::STATUS_FAILED, $run->status);
        $this->assertNotNull($run->finished_at);
    }
}
