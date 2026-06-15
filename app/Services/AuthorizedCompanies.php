<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait AuthorizedCompanies
{
    public function authorizedCompanyIds(User $user): array
    {
        if ($user->role?->name === 'Super Admin') {
            return Company::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return array_map('intval', $user->company_access ?? []);
    }

    public function scopeAuthorizedCompanies(Builder $query, User $user, string $column = 'company_id'): Builder
    {
        $ids = $this->authorizedCompanyIds($user);

        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($column, $ids);
    }

    public function canAccessCompany(User $user, ?int $companyId): bool
    {
        if ($companyId === null) {
            return false;
        }

        return in_array($companyId, $this->authorizedCompanyIds($user), true);
    }
}
