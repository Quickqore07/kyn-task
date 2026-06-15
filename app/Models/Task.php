<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Support\Filterable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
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
])]
class Task extends Model
{
    use Filterable;

    protected $sortable = [
        'name',
        'priority',
        'status',
        'start_date',
        'end_date',
        'expected_end_date',
        'created_at',
    ];

    protected $allowedFilters = [
        'name',
        'description',
        'priority',
        'status',
        'start_date',
        'end_date',
        'expected_end_date',
        'assign_to',
        'created_by',
        'created_at',
        'updated_at',
    ];

    protected $searchableColumns = [
        'name',
        'description',
    ];

    protected $appends = [
        'task_number',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assign_to');
    }

    public function comments()
    {
        return $this->hasMany(TaskComment::class);
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($user->role?->name === 'Super Admin') {
            return true;
        }

        $treeIds = $user->fullTreeIds();

        return in_array($this->created_by, $treeIds, true)
            || in_array($this->assign_to, $treeIds, true);
    }

    public function getTaskNumberAttribute(): string
    {
        return 'T' . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
        ];
    }
}
