<?php

namespace App\Http\Controllers\Api;

use App\Exports\TasksExport;
use App\Http\Controllers\Controller;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\Permission;
use App\Services\TaskActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaskController extends Controller
{
    private const IMAGE_FIELDS = ['image_1', 'image_2', 'image_3'];

    public function __construct(
        protected FileUploadService $fileUploadService,
        protected TaskActivityService $taskActivityService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'index'), 403);

        $tasks = $this->taskQuery($request)->filter();

        $tasks->getCollection()->transform(fn (Task $task) => $this->transformTask($task));

        return response()->json([
            'collection' => $tasks,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'index'), 403);

        $tasks = $this->taskQuery($request)
            ->filter(null, ['paginate' => false])
            ->get();

        $filename = 'tasks-'.now()->format('Y-m-d-His').'.xlsx';

        return Excel::download(new TasksExport($tasks), $filename);
    }

    public function create(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'create'), 403);

        return response()->json([
            'form' => $this->formData(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'create'), 403);

        $validated = $this->validateTask($request);

        $payload = [
            ...$validated,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ];

        $payload = $this->handleImageUploads($request, $payload);

        $task = Task::query()->create($payload);
        $task->load(['creator:id,name', 'updater:id,name', 'assignee:id,name']);

        $this->taskActivityService->logCreation($task, $request->user());

        return response()->json([
            'id' => $task->id,
            'message' => 'Task created successfully.',
        ], 201);
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'show'), 403);
        abort_unless($task->isAccessibleBy($request->user()), 403);

        $task->load([
            'creator:id,name',
            'updater:id,name',
            'assignee:id,name',
            'comments' => fn ($query) => $query->with('creator:id,name')->orderBy('created_at'),
        ]);

        return response()->json([
            'model' => $this->transformTask($task, includeComments: true),
        ]);
    }

    public function updateStatus(Request $request, Task $task): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'update'), 403);
        abort_unless($task->isAccessibleBy($request->user()), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'comment' => ['required_if:status,'.TaskStatus::Completed->value, 'nullable', 'string'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip'],
        ]);

        $status = TaskStatus::from($validated['status']);
        $previousStatus = $task->status;

        $payload = [
            'status' => $status,
            'updated_by' => $request->user()->id,
        ];

        if ($status === TaskStatus::Completed) {
            $payload['end_date'] = now()->toDateString();

            $commentPayload = [
                'task_id' => $task->id,
                'comment' => $validated['comment'],
                'type' => 'comment',
                'created_by' => $request->user()->id,
            ];

            if ($request->hasFile('attachment')) {
                $result = $this->fileUploadService->store($request->file('attachment'), 'task-comments');
                $commentPayload['attachment'] = $result['path'];
            }

            TaskComment::query()->create($commentPayload);
        }

        $task->update($payload);

        if ($previousStatus !== $status) {
            $this->taskActivityService->logStatusChange($task, $request->user(), $previousStatus, $status);
        }
        $task->load([
            'creator:id,name',
            'updater:id,name',
            'assignee:id,name',
            'comments' => fn ($query) => $query->with('creator:id,name')->orderBy('created_at'),
        ]);

        return response()->json([
            'model' => $this->transformTask($task, includeComments: true),
            'message' => 'Task status updated successfully.',
        ]);
    }

    public function edit(Request $request, Task $task): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'update'), 403);

        $task->load(['creator:id,name', 'updater:id,name', 'assignee:id,name']);

        return response()->json([
            'form' => [
                ...$this->formData(),
                'name' => $task->name,
                'description' => $task->description,
                'start_date' => $task->start_date,
                'end_date' => $task->end_date,
                'expected_end_date' => $task->expected_end_date,
                'priority' => $task->priority?->value,
                'status' => $task->status?->value,
                'assign_to' => $task->assign_to,
                'assignee' => $task->assignee,
                'image_1' => $task->image_1,
                'image_2' => $task->image_2,
                'image_3' => $task->image_3,
                'image_1_url' => $this->fileUploadService->url($task->image_1 ?? ''),
                'image_2_url' => $this->fileUploadService->url($task->image_2 ?? ''),
                'image_3_url' => $this->fileUploadService->url($task->image_3 ?? ''),
            ],
        ]);
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'update'), 403);

        $validated = $this->validateTask($request);

        $original = $task->only([
            'name',
            'description',
            'start_date',
            'end_date',
            'expected_end_date',
            'priority',
            'status',
            'assign_to',
        ]);

        $payload = [
            ...$validated,
            'updated_by' => $request->user()->id,
        ];

        $payload = $this->handleImageUploads($request, $payload, $task);

        $task->update($payload);
        $this->taskActivityService->logChanges($task, $request->user(), $original, $payload, $request);
        $task->load(['creator:id,name', 'updater:id,name', 'assignee:id,name']);

        return response()->json([
            'id' => $task->id,
            'message' => 'Task updated successfully.',
        ]);
    }

    private function taskQuery(Request $request)
    {
        $user = User::query()->find(Auth::user()->id);

        return Task::query()
            ->with([
                'creator:id,name',
                'updater:id,name',
                'assignee:id,name',
            ])
            ->where(function ($query) use ($user) {
                if ($user->role->name == 'Super Admin') {
                    return;
                }

                $query->whereIn('created_by', $user->fullTreeIds())
                    ->orWhereIn('assign_to', $user->fullTreeIds());
            })
            ->select([
                'id',
                'name',
                'description',
                'start_date',
                'end_date',
                'expected_end_date',
                'image_1',
                'image_2',
                'image_3',
                'priority',
                'status',
                'created_by',
                'updated_by',
                'assign_to',
                'created_at',
                'updated_at',
            ]);
    }

    private function validateTask(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'expected_end_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'assign_to' => ['nullable', Rule::exists('users', 'id')],
            'image_1' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip'],
            'image_2' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip'],
            'image_3' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip'],
        ]);
    }

    private function handleImageUploads(Request $request, array $payload, ?Task $task = null): array
    {
        foreach (self::IMAGE_FIELDS as $field) {
            if (! $request->hasFile($field)) {
                continue;
            }

            if ($task?->{$field}) {
                $this->fileUploadService->delete($task->{$field});
            }

            $result = $this->fileUploadService->store($request->file($field), 'tasks');
            $payload[$field] = $result['path'];
        }

        return $payload;
    }

    private function transformTask(Task $task, bool $includeComments = false): array
    {
        $data = $task->toArray();

        $data['priority'] = $task->priority?->value;
        $data['status'] = $task->status?->value;

        foreach (self::IMAGE_FIELDS as $field) {
            $data[$field.'_url'] = $this->fileUploadService->url($task->{$field} ?? '');
        }

        $data['deletable'] = false;
        $data['statuses'] = collect(TaskStatus::cases())->map(fn (TaskStatus $status) => [
            'value' => $status->value,
            'label' => $status->label(),
        ])->values()->all();

        if ($includeComments && $task->relationLoaded('comments')) {
            $data['comments'] = $task->comments->map(fn (TaskComment $comment) => [
                'id' => $comment->id,
                'task_id' => $comment->task_id,
                'comment' => $comment->comment,
                'type' => $comment->type ?? 'comment',
                'attachment' => $comment->attachment,
                'attachment_url' => $this->fileUploadService->url($comment->attachment ?? ''),
                'created_by' => $comment->created_by,
                'creator' => $comment->creator,
                'created_at' => $comment->created_at,
                'updated_at' => $comment->updated_at,
            ])->values()->all();
        }

        return $data;
    }

    private function formData(): array
    {
        return [
            'name' => '',
            'description' => '',
            'start_date' => '',
            'end_date' => '',
            'expected_end_date' => '',
            'priority' => TaskPriority::Medium->value,
            'status' => TaskStatus::Pending->value,
            'assign_to' => '',
            'assignee' => null,
            'image_1' => null,
            'image_2' => null,
            'image_3' => null,
            'image_1_url' => '',
            'image_2_url' => '',
            'image_3_url' => '',
            'priorities' => TaskPriority::values(),
            'statuses' => collect(TaskStatus::cases())->map(fn (TaskStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values()->all(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
