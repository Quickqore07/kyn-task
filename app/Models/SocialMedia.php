<?php

namespace App\Models;

use App\Support\Filterable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'created_by', 'active'])]
class SocialMedia extends Model
{
    use Filterable;

    protected $table = 'social_media';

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

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }
}
