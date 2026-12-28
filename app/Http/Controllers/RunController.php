<?php

namespace App\Http\Controllers;

use App\Http\Resources\TestRunResource;
use App\Jobs\RunTestsJob;
use App\Models\Component;
use App\Models\TestCase;
use App\Models\TestRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class RunController extends Controller
{
    /**
     * Queue a simulated test run for the component's approved test cases.
     */
    public function store(Component $component): JsonResponse
    {
        $approvedTestCasesCount = $component->testCases()
            ->where('status', TestCase::STATUS_APPROVED)
            ->count();

        if ($approvedTestCasesCount === 0) {
            throw ValidationException::withMessages([
                'run' => 'Approve at least one test case before starting a run.',
            ]);
        }

        $run = $component->runs()->create([
            'status' => TestRun::STATUS_QUEUED,
        ]);

        RunTestsJob::dispatch($run->id);

        return (new TestRunResource($run->refresh()))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified test run.
     */
    public function show(TestRun $run): TestRunResource
    {
        return new TestRunResource($run);
    }
}
