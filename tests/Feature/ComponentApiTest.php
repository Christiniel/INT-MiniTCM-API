<?php

namespace Tests\Feature;

use App\Models\Component;
use App\Models\TestCase as TestCaseModel;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ComponentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_index_returns_paginated_components_with_test_case_counts(): void
    {
        $login = Component::factory()->create(['name' => 'Login form']);
        TestCaseModel::factory()->count(3)->create(['component_id' => $login->id]);
        Component::factory()->create(['name' => 'Checkout page']);

        $response = $this->getJson('/api/components');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Checkout page')
            ->assertJsonPath('data.0.test_cases_count', 0)
            ->assertJsonPath('data.1.name', 'Login form')
            ->assertJsonPath('data.1.test_cases_count', 3)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_index_paginates_components_ten_per_page(): void
    {
        foreach (range(1, 12) as $index) {
            Component::factory()->create([
                'name' => sprintf('Component %02d', $index),
                'route' => "/component-{$index}",
            ]);
        }

        $this->getJson('/api/components')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.name', 'Component 01')
            ->assertJsonPath('data.9.name', 'Component 10')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 12);

        $this->getJson('/api/components?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Component 11')
            ->assertJsonPath('data.1.name', 'Component 12')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_index_searches_components_by_name_and_route(): void
    {
        Component::factory()->create(['name' => 'Checkout page', 'route' => '/checkout']);
        Component::factory()->create(['name' => 'Login form', 'route' => '/login']);
        Component::factory()->create(['name' => 'Account overview', 'route' => '/billing']);

        $this->getJson('/api/components?search=CHECK')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Checkout page')
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/components?search=bill')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Account overview');

        $this->getJson('/api/components?search=missing')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_index_sorts_components_by_supported_columns(): void
    {
        $gamma = Component::factory()->create(['name' => 'Gamma', 'route' => '/z']);
        Component::factory()->create(['name' => 'Alpha', 'route' => '/a']);
        Component::factory()->create(['name' => 'Beta', 'route' => '/m']);
        TestCaseModel::factory()->count(2)->create(['component_id' => $gamma->id]);

        $this->getJson('/api/components?sort=name&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Gamma')
            ->assertJsonPath('data.1.name', 'Beta')
            ->assertJsonPath('data.2.name', 'Alpha');

        $this->getJson('/api/components?sort=test_cases_count&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Gamma')
            ->assertJsonPath('data.0.test_cases_count', 2);

        $this->getJson('/api/components?sort=route&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Alpha');
    }

    public function test_index_rejects_invalid_sort_and_direction_parameters(): void
    {
        $this->getJson('/api/components?sort=created_at&direction=sideways')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort', 'direction']);
    }

    public function test_store_creates_a_component(): void
    {
        $response = $this->postJson('/api/components', [
            'name' => 'Login form',
            'route' => '/login',
            'description' => 'Sign-in screen for customers.',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('name', 'Login form')
            ->assertJsonPath('route', '/login')
            ->assertJsonPath('test_cases_count', 0);

        $this->assertDatabaseHas('components', [
            'name' => 'Login form',
            'route' => '/login',
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->postJson('/api/components', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'route']);
    }

    public function test_show_returns_a_component_with_test_cases_and_recent_runs(): void
    {
        $component = Component::factory()->create(['name' => 'Login form']);
        TestCaseModel::factory()->count(2)->create(['component_id' => $component->id]);
        TestRun::factory()->passed()->create(['component_id' => $component->id]);

        $this->getJson("/api/components/{$component->id}")
            ->assertOk()
            ->assertJsonPath('name', 'Login form')
            ->assertJsonPath('test_cases_count', 2)
            ->assertJsonCount(2, 'test_cases')
            ->assertJsonCount(1, 'runs')
            ->assertJsonPath('runs.0.status', TestRun::STATUS_PASSED);
    }

    public function test_update_changes_a_component(): void
    {
        $component = Component::factory()->create();

        $this->patchJson("/api/components/{$component->id}", [
            'name' => 'Updated login form',
            'route' => '/sign-in',
            'description' => 'Updated description.',
        ])
            ->assertOk()
            ->assertJsonPath('name', 'Updated login form')
            ->assertJsonPath('route', '/sign-in');

        $this->assertDatabaseHas('components', [
            'id' => $component->id,
            'name' => 'Updated login form',
            'route' => '/sign-in',
        ]);
    }

    public function test_update_rejects_an_empty_name(): void
    {
        $component = Component::factory()->create();

        $this->patchJson("/api/components/{$component->id}", [
            'name' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_destroy_deletes_a_component_and_its_test_cases_and_runs(): void
    {
        $component = Component::factory()->create();
        $testCase = TestCaseModel::factory()->create(['component_id' => $component->id]);
        $run = TestRun::factory()->create(['component_id' => $component->id]);

        $this->deleteJson("/api/components/{$component->id}")->assertNoContent();

        $this->assertDatabaseMissing('components', ['id' => $component->id]);
        $this->assertDatabaseMissing('test_cases', ['id' => $testCase->id]);
        $this->assertDatabaseMissing('test_runs', ['id' => $run->id]);
    }
}
