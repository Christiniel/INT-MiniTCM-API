<?php

namespace Database\Factories;

use App\Models\Component;
use App\Models\TestRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TestRun>
 */
class TestRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'component_id' => Component::factory(),
            'status' => TestRun::STATUS_QUEUED,
            'passed_count' => 0,
            'failed_count' => 0,
            'started_at' => null,
            'finished_at' => null,
        ];
    }

    public function running(): static
    {
        return $this->state(fn (): array => [
            'status' => TestRun::STATUS_RUNNING,
            'started_at' => now(),
            'finished_at' => null,
        ]);
    }

    public function passed(int $passedCount = 5): static
    {
        return $this->state(fn (): array => [
            'status' => TestRun::STATUS_PASSED,
            'passed_count' => $passedCount,
            'failed_count' => 0,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
    }

    public function failed(int $passedCount = 3, int $failedCount = 1): static
    {
        return $this->state(fn (): array => [
            'status' => TestRun::STATUS_FAILED,
            'passed_count' => $passedCount,
            'failed_count' => $failedCount,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
    }
}
