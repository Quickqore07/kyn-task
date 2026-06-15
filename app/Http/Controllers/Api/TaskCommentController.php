<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskComment;
use App\Services\FileUploadService;
use App\Services\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    public function __construct(
        protected FileUploadService $fileUploadService,
    ) {}

    public function index(Request $request, Task $task): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'task', 'show'), 403);
        abort_unless($task->isAccessibleBy($request->user()), 403);

        $comments = $task->comments()
            ->with('creator:id,name')
            ->orderBy('created_at')
            ->get()
            ->map(fn (TaskComment $comment) => $this->transformComment($comment));

        return response()->json([
            'collection' => $comments,
        ]);
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        abort_unless(
            Permission::can($request->user(), 'task', 'update')
            || Permission::can($request->user(), 'task', 'comment'),
            403
        );
        abort_unless($task->isAccessibleBy($request->user()), 403);

        $validated = $request->validate([
            'comment' => ['required', 'string'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip'],
        ]);

        $payload = [
            'task_id' => $task->id,
            'comment' => $validated['comment'],
            'type' => 'comment',
            'created_by' => $request->user()->id,
        ];

        if ($request->hasFile('attachment')) {
            $result = $this->fileUploadService->store($request->file('attachment'), 'task-comments');
            $payload['attachment'] = $result['path'];
        }

        $comment = TaskComment::query()->create($payload);
        $comment->load('creator:id,name');

        return response()->json([
            'model' => $this->transformComment($comment),
            'message' => 'Comment added successfully.',
        ], 201);
    }

    private function transformComment(TaskComment $comment): array
    {
        return [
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
        ];
    }
}
