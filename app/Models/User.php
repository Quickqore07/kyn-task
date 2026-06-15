<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Filterable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'role_id', 'parent_id', 'company_access', 'password', 'view_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, Filterable;

    protected $sortable = [
        'name',
        'username',
        'email',
        'created_at',
    ];

    protected $allowedFilters = [
        'name',
        'username',
        'email',
        'role_id',
        'created_at',
        'updated_at',
    ];

    protected $searchableColumns = [
        'name',
        'username',
        'email',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function descendantIds(): array
    {
        $ids = [];

        foreach ($this->children()->pluck('id') as $childId) {
            $ids[] = $childId;

            $child = static::query()->find($childId);

            if ($child) {
                $ids = array_merge($ids, $child->descendantIds());
            }
        }

        return array_values(array_unique($ids));
    }

    public function fullTreeIds(): array
    {
        return array_merge([$this->id], $this->descendantIds());
    }

    

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'company_access' => 'array',
        ];
    }
}
