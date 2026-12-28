<?php

namespace App\Http\Controllers;

use App\Models\Component;
use App\Models\TestCase;
use App\Models\TestRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class StatsController extends Controller
{
    /**
     * Return test case and test run counts grouped by status.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Collection<string, int|string> $testCaseCounts */
        $testCaseCounts = TestCase::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        /** @var Collection<string, int|string> $runCounts */
        $runCounts = TestRun::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'components' => Component::query()->count(),
            'test_cases' => [
                'total' => (int) $testCaseCounts->sum(),
                TestCase::STATUS_DRAFT => (int) ($testCaseCounts[TestCase::STATUS_DRAFT] ?? 0),
                TestCase::STATUS_APPROVED => (int) ($testCaseCounts[TestCase::STATUS_APPROVED] ?? 0),
                TestCase::STATUS_REJECTED => (int) ($testCaseCounts[TestCase::STATUS_REJECTED] ?? 0),
            ],
            'runs' => [
                'total' => (int) $runCounts->sum(),
                TestRun::STATUS_QUEUED => (int) ($runCounts[TestRun::STATUS_QUEUED] ?? 0),
                TestRun::STATUS_RUNNING => (int) ($runCounts[TestRun::STATUS_RUNNING] ?? 0),
                TestRun::STATUS_PASSED => (int) ($runCounts[TestRun::STATUS_PASSED] ?? 0),
                TestRun::STATUS_FAILED => (int) ($runCounts[TestRun::STATUS_FAILED] ?? 0),
            ],
        ]);
    }
}
