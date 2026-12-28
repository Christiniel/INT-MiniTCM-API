<?php

namespace Tests\Feature;

use App\Models\Component;
use App\Models\TestCase as TestCaseModel;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StatsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_stats_returns_counts_grouped_by_status(): void
    {
        $firstComponent = Component::factory()->create();
        $secondComponent = Component::factory()->create();

        TestCaseModel::factory()->count(2)->draft()->create(['component_id' => $firstComponent->id]);
        TestCaseModel::factory()->count(2)->approved()->create(['component_id' => $firstComponent->id]);
        TestCaseModel::factory()->rejected()->create(['component_id' => $secondComponent->id]);

        TestRun::factory()->count(2)->passed()->create(['component_id' => $firstComponent->id]);
        TestRun::factory()->failed()->create(['component_id' => $secondComponent->id]);
        TestRun::factory()->create(['component_id' => $secondComponent->id]);

        $this->getJson('/api/stats')
            ->assertOk()
            ->assertExactJson([
                'components' => 2,
                'test_cases' => [
                    'total' => 5,
                    'draft' => 2,
                    'approved' => 2,
                    'rejected' => 1,
                ],
                'runs' => [
                    'total' => 4,
                    'queued' => 1,
                    'running' => 0,
                    'passed' => 2,
                    'failed' => 1,
                ],
            ]);
    }
}
