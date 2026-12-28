<?php

namespace Tests\Feature;

use App\Models\Component;
use App\Models\TestCase as TestCaseModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TestCaseApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_index_returns_all_test_cases_for_a_component(): void
    {
        $component = Component::factory()->create();
        TestCaseModel::factory()->count(3)->create(['component_id' => $component->id]);

        $this->getJson("/api/components/{$component->id}/test-cases")
            ->assertOk()
            ->assertJsonCount(3);
    }

    public function test_index_filters_test_cases_by_status(): void
    {
        $component = Component::factory()->create();
        TestCaseModel::factory()->count(2)->draft()->create(['component_id' => $component->id]);
        TestCaseModel::factory()->count(2)->approved()->create(['component_id' => $component->id]);
        TestCaseModel::factory()->rejected()->create(['component_id' => $component->id]);

        $response = $this->getJson("/api/components/{$component->id}/test-cases?status=approved");

        $response
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.status', TestCaseModel::STATUS_APPROVED)
            ->assertJsonPath('1.status', TestCaseModel::STATUS_APPROVED);
    }

    public function test_index_rejects_an_invalid_status_filter(): void
    {
        $component = Component::factory()->create();

        $this->getJson("/api/components/{$component->id}/test-cases?status=unknown")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_store_creates_a_draft_test_case(): void
    {
        $component = Component::factory()->create();

        $response = $this->postJson("/api/components/{$component->id}/test-cases", [
            'title' => 'Sign in with valid credentials',
            'steps' => [
                'Open the login page.',
                'Enter a valid email and password.',
                'Click Sign in.',
            ],
            'expected_result' => 'The user is redirected to the dashboard.',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('component_id', $component->id)
            ->assertJsonPath('title', 'Sign in with valid credentials')
            ->assertJsonPath('steps', [
                'Open the login page.',
                'Enter a valid email and password.',
                'Click Sign in.',
            ])
            ->assertJsonPath('status', TestCaseModel::STATUS_DRAFT);

        $this->assertDatabaseCount('test_cases', 1);
    }

    public function test_store_validates_required_fields(): void
    {
        $component = Component::factory()->create();

        $this->postJson("/api/components/{$component->id}/test-cases", [
            'title' => '',
            'steps' => [],
            'expected_result' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'steps', 'expected_result']);
    }

    public function test_show_returns_a_test_case(): void
    {
        $testCase = TestCaseModel::factory()->approved()->create([
            'title' => 'Shows the test case',
        ]);

        $this->getJson("/api/test-cases/{$testCase->id}")
            ->assertOk()
            ->assertJsonPath('id', $testCase->id)
            ->assertJsonPath('component_id', $testCase->component_id)
            ->assertJsonPath('title', 'Shows the test case')
            ->assertJsonPath('status', TestCaseModel::STATUS_APPROVED)
            ->assertJsonPath('steps', $testCase->steps);
    }

    public function test_update_changes_status_and_content(): void
    {
        $testCase = TestCaseModel::factory()->draft()->create();

        $this->patchJson("/api/test-cases/{$testCase->id}", [
            'status' => TestCaseModel::STATUS_APPROVED,
            'title' => 'Updated title',
        ])
            ->assertOk()
            ->assertJsonPath('status', TestCaseModel::STATUS_APPROVED)
            ->assertJsonPath('title', 'Updated title');

        $this->assertDatabaseHas('test_cases', [
            'id' => $testCase->id,
            'status' => TestCaseModel::STATUS_APPROVED,
            'title' => 'Updated title',
        ]);
    }

    public function test_put_changes_test_case_content(): void
    {
        $testCase = TestCaseModel::factory()->create();

        $this->putJson("/api/test-cases/{$testCase->id}", [
            'title' => 'Replaced title',
            'steps' => ['Open the page.', 'Click the button.'],
            'expected_result' => 'A confirmation appears.',
        ])
            ->assertOk()
            ->assertJsonPath('title', 'Replaced title')
            ->assertJsonPath('steps', ['Open the page.', 'Click the button.'])
            ->assertJsonPath('expected_result', 'A confirmation appears.');

        $this->assertDatabaseHas('test_cases', [
            'id' => $testCase->id,
            'title' => 'Replaced title',
            'expected_result' => 'A confirmation appears.',
        ]);
    }

    public function test_update_rejects_an_invalid_status(): void
    {
        $testCase = TestCaseModel::factory()->create();

        $this->patchJson("/api/test-cases/{$testCase->id}", [
            'status' => 'archived',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_destroy_deletes_a_test_case(): void
    {
        $testCase = TestCaseModel::factory()->create();

        $this->deleteJson("/api/test-cases/{$testCase->id}")->assertNoContent();

        $this->assertDatabaseMissing('test_cases', ['id' => $testCase->id]);
    }
}
