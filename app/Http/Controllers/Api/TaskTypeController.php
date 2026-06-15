<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TaskType;
use App\Services\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task_type', 'index'), 403);

        $taskTypes = TaskType::query()
            ->with(['creator:id,name'])
            ->select(['id', 'name', 'created_by', 'active', 'created_at', 'updated_at'])
            ->filter();

        $taskTypes->getCollection()->transform(function (TaskType $item) {
            $item->deletable = true;

            return $item;
        });

        return response()->json([
            'collection' => $taskTypes,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task_type', 'create'), 403);

        return response()->json([
            'form' => $this->formData(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task_type', 'create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
        ]);

        $taskType = TaskType::query()->create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'id' => $taskType->id,
            'message' => 'Task type created successfully.',
        ], 201);
    }

    public function show(Request $request, $id): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task_type', 'show'), 403);
        $taskType = TaskType::query()->findOrFail($id);
        $taskType->load(['creator:id,name']);

        return response()->json([
            'model' => $taskType->only([
                'id',
                'name',
                'active',
                'created_by',
                'creator',
                'created_at',
                'updated_at',
            ]),
        ]);
    }

    public function edit(Request $request, $id): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task_type', 'update'), 403);
        $taskType = TaskType::query()->findOrFail($id);

        return response()->json([
            'form' => [
                ...$this->formData(),
                'name' => $taskType->name,
                'active' => (int) $taskType->active,
            ],
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task_type', 'update'), 403);
        $taskType = TaskType::query()->findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('task_types', 'name')->ignore($taskType->id)],
            'active' => ['required', 'boolean'],
        ]);

        $taskType->update($validated);

        return response()->json([
            'id' => $taskType->id,
            'message' => 'Task type updated successfully.',
        ]);
    }

    public function destroy(Request $request, TaskType $taskType): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task_type', 'delete'), 403);

        $taskType->delete();

        return response()->json([
            'deleted' => true,
            'message' => 'Task type deleted.',
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $items = TaskType::query()
            ->when($request->query('query'), function ($query, $search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->where('active', true)
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name']);

        return response()->json([
            'collection' => $items,
        ]);
    }

    private function formData(): array
    {
        return [
            'name' => '',
            'active' => 1,
        ];
    }
}
