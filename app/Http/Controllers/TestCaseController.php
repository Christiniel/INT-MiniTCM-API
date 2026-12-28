<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTestCaseRequest;
use App\Http\Requests\UpdateTestCaseRequest;
use App\Http\Resources\TestCaseResource;
use App\Models\Component;
use App\Models\TestCase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class TestCaseController extends Controller
{
    /**
     * Display the test cases for a component, optionally filtered by status.
     */
    public function index(Request $request, Component $component): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(TestCase::STATUSES)],
        ]);

        $status = $validated['status'] ?? null;

        $testCases = $component->testCases()
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return TestCaseResource::collection($testCases);
    }

    /**
     * Store a newly created test case for a component.
     */
    public function store(StoreTestCaseRequest $request, Component $component): JsonResponse
    {
        $testCase = $component->testCases()->create($request->validated());

        return (new TestCaseResource($testCase))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified test case.
     */
    public function show(TestCase $testCase): TestCaseResource
    {
        return new TestCaseResource($testCase);
    }

    /**
     * Update the specified test case.
     */
    public function update(UpdateTestCaseRequest $request, TestCase $testCase): TestCaseResource
    {
        $testCase->update($request->validated());

        return new TestCaseResource($testCase->refresh());
    }

    /**
     * Remove the specified test case.
     */
    public function destroy(TestCase $testCase): Response
    {
        $testCase->delete();

        return response()->noContent();
    }
}
