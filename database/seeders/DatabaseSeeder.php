<?php

namespace Database\Seeders;

use App\Models\Component;
use App\Models\TestCase;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'demo@minitcm.test'],
            ['name' => 'Demo Tester', 'password' => 'password'],
        );

        $components = [
            [
                'name' => 'Login form',
                'route' => '/login',
                'description' => 'Email and password sign-in screen with validation, password visibility toggle and error states.',
            ],
            [
                'name' => 'Checkout page',
                'route' => '/checkout',
                'description' => 'Order summary, shipping address, payment method selection and place-order confirmation.',
            ],
            [
                'name' => 'User profile',
                'route' => '/profile',
                'description' => 'Account details, avatar upload and personal information editing for signed-in customers.',
            ],
            [
                'name' => 'Search results',
                'route' => '/search',
                'description' => 'Search input, filters, sorting controls and paginated result cards.',
            ],
            [
                'name' => 'Settings panel',
                'route' => '/settings',
                'description' => 'Notification preferences, security options and workspace defaults.',
            ],
        ];

        foreach ($components as $componentData) {
            $component = Component::factory()->create($componentData);

            TestCase::factory()
                ->count(fake()->numberBetween(3, 6))
                ->create(['component_id' => $component->id]);

            $approvedCount = $component->testCases()
                ->where('status', TestCase::STATUS_APPROVED)
                ->count();

            if ($approvedCount === 0) {
                continue;
            }

            foreach (range(1, fake()->numberBetween(1, 2)) as $runIndex) {
                $failedCount = fake()->numberBetween(0, intdiv($approvedCount, 2));
                $passedCount = $approvedCount - $failedCount;
                $startedAt = now()->subMinutes(fake()->numberBetween(20, 600));

                TestRun::factory()->create([
                    'component_id' => $component->id,
                    'status' => $failedCount > 0 ? TestRun::STATUS_FAILED : TestRun::STATUS_PASSED,
                    'passed_count' => $passedCount,
                    'failed_count' => $failedCount,
                    'started_at' => $startedAt,
                    'finished_at' => $startedAt->copy()->addSeconds($approvedCount),
                ]);
            }
        }
    }
}
