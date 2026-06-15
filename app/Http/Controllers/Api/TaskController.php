<?php

namespace App\Http\Controllers\Api;

use App\Exports\TasksExport;
use App\Http\Controllers\Controller;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Company;
use App\Models\SocialMedia;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskType;
use App\Models\User;
use App\Services\AuthorizedCompanies;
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
    use AuthorizedCompanies;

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
            'form' => $this->formData($request->user()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'create'), 403);

        $validated = $this->validateTask($request, $request->user());
        $assigneeIds = array_map('intval', $validated['assign_to'] ?? []);
        unset($validated['assign_to']);

        $payload = [
            ...$validated,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ];

        $payload = $this->handleImageUploads($request, $payload);

        $task = Task::query()->create($payload);
        $task->assignees()->sync($assigneeIds);
        $task->load(['creator:id,name', 'updater:id,name', 'assignees:id,name']);

        $this->taskActivityService->logCreation($task, $request->user());

        return response()->json([
            'id' => $task->id,
            'message' => 'Task created successfully.',
        ], 201);
    }

    public function show(Request $request, $id): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'show'), 403);
        $task = Task::query()->findOrFail($id);
        abort_unless($task->isAccessibleBy($request->user()), 403);

        $task->load([
            'creator:id,name',
            'updater:id,name',
            'assignees:id,name',
            'comments' => fn ($query) => $query->with('creator:id,name')->orderBy('created_at'),
            'company:id,name',
            'taskType:id,name',
        ]);

        return response()->json([
            'model' => $this->transformTask($task, includeComments: true),
        ]);
    }

    public function updateSocialMedia(Request $request, $id): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'update'), 403);
        $task = Task::query()->findOrFail($id);
        abort_unless($task->isAccessibleBy($request->user()), 403);

        $validated = $request->validate([
            'social_media_id' => ['required', 'integer', Rule::exists('social_media', 'id')],
            'value' => ['required', 'boolean'],
        ]);

        $socialMedia = SocialMedia::query()->findOrFail($validated['social_media_id']);

        abort_unless($socialMedia->active, 422, 'Social media is not active.');

        $current = $task->social_media ?? [];
        $key = (string) $validated['social_media_id'];
        $newValue = $validated['value'] ? 1 : 0;
        $previousValue = (int) ($current[$key] ?? 0);

        $current[$key] = $newValue;

        $task->update([
            'social_media' => $current,
            'updated_by' => $request->user()->id,
        ]);

        if ($previousValue !== $newValue) {
            $this->taskActivityService->logSocialMediaChange($task, $request->user(), $socialMedia->name, $newValue);
        }

        $task->load([
            'creator:id,name',
            'updater:id,name',
            'assignees:id,name',
            'comments' => fn ($query) => $query->with('creator:id,name')->orderBy('created_at'),
            'company:id,name',
            'taskType:id,name',
        ]);

        return response()->json([
            'model' => $this->transformTask($task, includeComments: true),
            'message' => 'Social media updated successfully.',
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
            'assignees:id,name',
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
        abort_unless($task->isAccessibleBy($request->user()), 403);

        $task->load(['creator:id,name', 'updater:id,name', 'assignees:id,name', 'company:id,name', 'taskType:id,name']);

        return response()->json([
            'form' => [
                ...$this->formData($request->user()),
                'name' => $task->name,
                'description' => $task->description,
                'start_date' => $task->start_date,
                'end_date' => $task->end_date,
                'expected_end_date' => $task->expected_end_date,
                'priority' => $task->priority?->value,
                'status' => $task->status?->value,
                'assign_to' => $task->assignees->pluck('id')->all(),
                'assignees' => $task->assignees,
                'company_id' => $task->company_id,
                'company' => $task->company,
                'task_type_id' => $task->task_type_id,
                'task_type' => $task->taskType,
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

        $validated = $this->validateTask($request, $request->user());
        $assigneeIds = array_map('intval', $validated['assign_to'] ?? []);
        unset($validated['assign_to']);

        $original = $task->only([
            'name',
            'description',
            'start_date',
            'end_date',
            'expected_end_date',
            'priority',
            'status',
            'task_type_id',
        ]);

        $originalAssigneeIds = array_map('intval', $task->assignees()->pluck('users.id')->all());

        $payload = [
            ...$validated,
            'updated_by' => $request->user()->id,
        ];

        $payload = $this->handleImageUploads($request, $payload, $task);

        $task->update($payload);
        $task->assignees()->sync($assigneeIds);
        $this->taskActivityService->logChanges($task, $request->user(), $original, $payload, $request);
        $this->taskActivityService->logAssigneeChanges($task, $request->user(), $originalAssigneeIds, $assigneeIds);
        $task->load(['creator:id,name', 'updater:id,name', 'assignees:id,name']);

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
                'assignees:id,name',
                'company:id,name',
                'taskType:id,name',
            ])
            ->where(function ($query) use ($user) {
                if ($user->role->name == 'Super Admin') {
                    return;
                }

                $query->whereIn('created_by', $user->fullTreeIds())
                    ->orWhereHas('assignees', fn ($assigneeQuery) => $assigneeQuery->whereIn('users.id', $user->fullTreeIds()));
            })
            ->when($user->role->name !== 'Super Admin', function ($query) use ($user) {
                $this->scopeAuthorizedCompanies($query, $user);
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
                'company_id',
                'task_type_id',
                'social_media',
                'created_at',
                'updated_at',
            ]);
    }

    private function validateTask(Request $request, User $user): array
    {
        $authorizedIds = $this->authorizedCompanyIds($user);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'expected_end_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'assign_to' => ['nullable', 'array'],
            'assign_to.*' => ['integer', Rule::exists('users', 'id')],
            'company_id' => [
                'required',
                Rule::exists('companies', 'id'),
                Rule::in($authorizedIds),
            ],
            'task_type_id' => ['nullable', 'integer', Rule::exists('task_types', 'id')],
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

            $data['active_social_media'] = $this->activeSocialMedia();
        }

        return $data;
    }

    private function activeSocialMedia(): array
    {
        return SocialMedia::query()
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->values()
            ->all();
    }

    private function formData(User $user): array
    {
        $companyIds = $this->authorizedCompanyIds($user);

        return [
            'name' => '',
            'description' => '',
            'start_date' => '',
            'end_date' => '',
            'expected_end_date' => '',
            'priority' => TaskPriority::Medium->value,
            'status' => TaskStatus::Pending->value,
            'assign_to' => [],
            'assignees' => [],
            'company_id' => '',
            'company' => null,
            'task_type_id' => '',
            'task_type' => null,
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
            'companies' => Company::query()
                ->whereIn('id', $companyIds)
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
