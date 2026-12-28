<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComponentRequest;
use App\Http\Requests\UpdateComponentRequest;
use App\Http\Resources\ComponentResource;
use App\Models\Component;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ComponentController extends Controller
{
    /**
     * Display a paginated listing of the components.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sort' => ['sometimes', 'nullable', Rule::in(['name', 'route', 'test_cases_count'])],
            'direction' => ['sometimes', 'nullable', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $sort = $validated['sort'] ?? 'name';
        $direction = $validated['direction'] ?? 'asc';

        $components = Component::query()
            ->withCount('testCases')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.addcslashes(mb_strtolower($search), '\\%_').'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(route) LIKE ?', [$term]);
                });
            })
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return ComponentResource::collection($components);
    }

    /**
     * Store a newly created component.
     */
    public function store(StoreComponentRequest $request): JsonResponse
    {
        $component = Component::query()->create($request->validated());
        $component->loadCount('testCases');

        return (new ComponentResource($component))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified component with its test cases and recent runs.
     */
    public function show(Component $component): ComponentResource
    {
        $component->loadCount('testCases');
        $component->load([
            'testCases' => fn (HasMany $relation) => $relation->orderByDesc('created_at')->orderByDesc('id'),
            'runs' => fn (HasMany $relation) => $relation->orderByDesc('created_at')->orderByDesc('id')->limit(10),
        ]);

        return new ComponentResource($component);
    }

    /**
     * Update the specified component.
     */
    public function update(UpdateComponentRequest $request, Component $component): ComponentResource
    {
        $component->update($request->validated());
        $component->loadCount('testCases');

        return new ComponentResource($component);
    }

    /**
     * Remove the specified component.
     */
    public function destroy(Component $component): Response
    {
        $component->delete();

        return response()->noContent();
    }
}
