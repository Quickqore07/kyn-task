<?php

namespace App\Models;

use App\Support\Filterable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'created_by', 'active'])]
class Company extends Model
{
    use Filterable;

    protected $sortable = [
        'name',
        'active',
        'created_at',
    ];

    protected $allowedFilters = [
        'name',
        'active',
        'created_by',
        'created_at',
        'updated_at',
    ];

    protected $searchableColumns = [
        'name',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }
}
