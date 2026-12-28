<?php

namespace App\Jobs;

use App\Models\TestCase;
use App\Models\TestRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Sleep;
use Throwable;

class RunTestsJob implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 300;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $testRunId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $run = TestRun::query()->find($this->testRunId);

        if ($run === null || $run->isFinished()) {
            return;
        }

        $approvedTestCases = $run->component->testCases()
            ->where('status', TestCase::STATUS_APPROVED)
            ->get();

        if ($approvedTestCases->isEmpty()) {
            $run->update([
                'status' => TestRun::STATUS_FAILED,
                'started_at' => $run->started_at ?? now(),
                'finished_at' => now(),
            ]);

            return;
        }

        $run->update([
            'status' => TestRun::STATUS_RUNNING,
            'started_at' => now(),
            'passed_count' => 0,
            'failed_count' => 0,
        ]);

        $passedCount = 0;
        $failedCount = 0;

        foreach ($approvedTestCases as $testCase) {
            Sleep::for(1)->second();

            if (random_int(1, 100) <= 90) {
                $passedCount++;
            } else {
                $failedCount++;
            }

            $run->update([
                'passed_count' => $passedCount,
                'failed_count' => $failedCount,
            ]);
        }

        $run->update([
            'status' => $failedCount === 0 ? TestRun::STATUS_PASSED : TestRun::STATUS_FAILED,
            'finished_at' => now(),
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Throwable $exception): void
    {
        $run = TestRun::query()->find($this->testRunId);

        if ($run !== null && ! $run->isFinished()) {
            $run->update([
                'status' => TestRun::STATUS_FAILED,
                'finished_at' => now(),
            ]);
        }
    }
}
