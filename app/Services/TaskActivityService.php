<?php

namespace App\Services;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskType;
use App\Models\User;
use Illuminate\Http\Request;

class TaskActivityService
{
    private const TRACKED_FIELDS = [
        'name',
        'description',
        'start_date',
        'end_date',
        'expected_end_date',
        'priority',
        'status',
        'task_type_id',
    ];

    private const IMAGE_FIELDS = ['image_1', 'image_2', 'image_3'];

    public function log(Task $task, int $userId, string $message, ?string $type = 'activity'): TaskComment
    {
        return TaskComment::query()->create([
            'task_id' => $task->id,
            'comment' => $message,
            'type' => $type,
            'created_by' => $userId,
        ]);
    }

    public function logCreation(Task $task, User $user): void
    {
        $this->log($task, $user->id, 'Task created.');

        if ($task->relationLoaded('assignees') && $task->assignees->isNotEmpty()) {
            $names = $task->assignees->pluck('name')->join(', ');
            $this->log($task, $user->id, "Task assigned to {$names}.");
        }
    }

    public function logAssigneeChanges(Task $task, User $user, array $oldAssigneeIds, array $newAssigneeIds): void
    {
        $added = array_diff($newAssigneeIds, $oldAssigneeIds);
        $removed = array_diff($oldAssigneeIds, $newAssigneeIds);

        foreach ($added as $id) {
            $this->log($task, $user->id, 'Task assigned to '.$this->userName((int) $id).'.');
        }

        foreach ($removed as $id) {
            $this->log($task, $user->id, 'Task unassigned from '.$this->userName((int) $id).'.');
        }
    }

    public function logChanges(Task $task, User $user, array $original, array $updated, Request $request): void
    {
        foreach (self::TRACKED_FIELDS as $field) {
            $oldValue = $this->normalizeValue($original[$field] ?? null);
            $newValue = $this->normalizeValue($updated[$field] ?? null);

            if ($oldValue === $newValue) {
                continue;
            }

            $message = match ($field) {
                'name' => "Name changed from \"{$oldValue}\" to \"{$newValue}\".",
                'description' => 'Description updated.',
                'start_date' => $this->dateChangeMessage('Start date', $oldValue, $newValue),
                'end_date' => $this->dateChangeMessage('End date', $oldValue, $newValue),
                'expected_end_date' => $this->dateChangeMessage('Expected end date', $oldValue, $newValue),
                'priority' => 'Priority changed from '.$this->formatPriority($oldValue).' to '.$this->formatPriority($newValue).'.',
                'status' => 'Status changed from '.$this->formatStatus($oldValue).' to '.$this->formatStatus($newValue).'.',
                'task_type_id' => 'Task type changed from '.$this->taskTypeName($oldValue).' to '.$this->taskTypeName($newValue).'.',
                default => null,
            };

            if ($message) {
                $this->log($task, $user->id, $message);
            }
        }

        foreach (self::IMAGE_FIELDS as $index => $field) {
            if (! $request->hasFile($field)) {
                continue;
            }

            $this->log($task, $user->id, 'Attachment '.($index + 1).' updated.');
        }
    }

    public function logSocialMediaChange(Task $task, User $user, string $name, int $value): void
    {
        $message = $value === 1
            ? "Social media \"{$name}\" marked."
            : "Social media \"{$name}\" unmarked.";

        $this->log($task, $user->id, $message, 'comment');
    }

    public function logStatusChange(Task $task, User $user, TaskStatus $from, TaskStatus $to): void
    {
        if ($from === $to) {
            return;
        }

        $this->log(
            $task,
            $user->id,
            'Status changed from '.$from->label().' to '.$to->label().'.',
        );
    }

    private function dateChangeMessage(string $label, ?string $oldValue, ?string $newValue): string
    {
        $old = $oldValue ?: 'none';
        $new = $newValue ?: 'none';

        return "{$label} changed from {$old} to {$new}.";
    }

    private function userName(int $userId): string
    {
        return User::query()->whereKey($userId)->value('name') ?? 'Unknown User';
    }

    private function normalizeValue(mixed $value): ?string
    {
        if ($value instanceof TaskStatus || $value instanceof TaskPriority) {
            return $value->value;
        }

        if ($value === '' || $value === null) {
            return null;
        }

        return (string) $value;
    }

    private function formatPriority(?string $value): string
    {
        if ($value === null) {
            return 'none';
        }

        return ucfirst($value);
    }

    private function formatStatus(?string $value): string
    {
        if ($value === null) {
            return 'none';
        }

        return TaskStatus::tryFrom($value)?->label() ?? $value;
    }

    private function taskTypeName(?string $value): string
    {
        if ($value === null) {
            return 'none';
        }

        return TaskType::query()->whereKey((int) $value)->value('name') ?? 'Unknown';
    }
}
