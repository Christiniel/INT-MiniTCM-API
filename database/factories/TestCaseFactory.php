<?php

namespace Database\Factories;

use App\Models\Component;
use App\Models\TestCase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TestCase>
 */
class TestCaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $steps = fake()->randomElements([
            'Open the page in a supported browser.',
            'Enter a valid email address and password.',
            'Click the primary action button.',
            'Confirm the success message is visible.',
            'Refresh the page and verify the saved state.',
            'Submit the form with empty required fields.',
            'Check that an inline validation message appears.',
            'Navigate back and confirm the previous screen still works.',
        ], fake()->numberBetween(2, 4));

        return [
            'component_id' => Component::factory(),
            'title' => fake()->sentence(4),
            'steps' => array_values($steps),
            'expected_result' => fake()->sentence(10),
            'status' => fake()->randomElement([
                TestCase::STATUS_DRAFT,
                TestCase::STATUS_DRAFT,
                TestCase::STATUS_APPROVED,
                TestCase::STATUS_APPROVED,
                TestCase::STATUS_APPROVED,
                TestCase::STATUS_REJECTED,
            ]),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => TestCase::STATUS_DRAFT,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => TestCase::STATUS_APPROVED,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => TestCase::STATUS_REJECTED,
        ]);
    }
}
