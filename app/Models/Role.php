<?php

namespace App\Models;

use App\Support\Filterable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'permission'])]
class Role extends Model
{
    use Filterable;

    protected $sortable = [
        'name',
        'created_at',
    ];

    protected $allowedFilters = [
        'name',
        'created_at',
        'updated_at',
    ];

    protected $searchableColumns = [
        'name',
    ];

    protected $appends = [
        'is_admin',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permission' => 'array',
        ];
    }
    public function getIsAdminAttribute(): bool
    {
        return $this->name === 'admin' || $this->name === 'Super Admin';
    }
}
