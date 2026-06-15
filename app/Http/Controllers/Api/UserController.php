<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'user', 'index'), 403);

        $users = User::query()
            ->with(['role:id,name', 'parent:id,name'])
            ->select(['id', 'name', 'username', 'email', 'role_id', 'parent_id', 'company_access', 'view_password', 'created_at', 'updated_at'])
            ->filter();

        $users->getCollection()->transform(function (User $user) use ($request) {
            $user->deletable = ! $request->user()->is($user) && ! $user->role->is_admin;

            return $user;
        });

        return response()->json([
            'collection' => $users,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'user', 'create'), 403);

        return response()->json([
            'form' => $this->formData(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'user', 'create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'parent_id' => ['nullable', Rule::exists('users', 'id')],
            'company_access' => ['nullable', 'array'],
            'company_access.*' => ['integer', Rule::exists('companies', 'id')],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::query()->create([
            ...$validated,
            'company_access' => $validated['company_access'] ?? [],
            'view_password' => $validated['password'],
        ]);

        $user->load('role:id,name');

        return response()->json([
            'id' => $user->id,
            'message' => 'User created successfully.',
        ], 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'user', 'show'), 403);

        $user->load(['role:id,name', 'parent:id,name']);
        $user->not_deletable = $request->user()->is($user);

        $companyIds = $user->company_access ?? [];
        $companies = $companyIds
            ? Company::query()->whereIn('id', $companyIds)->get(['id', 'name'])
            : collect();

        return response()->json([
            'model' => [
                ...$user->only(['id', 'name', 'username', 'email', 'role_id', 'parent_id', 'company_access', 'view_password', 'created_at', 'updated_at', 'role', 'parent', 'not_deletable']),
                'companies' => $companies,
            ],
        ]);
    }

    public function edit(Request $request, User $user): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'user', 'update'), 403);

        $user->load(['role:id,name', 'parent:id,name']);

        $companyIds = $user->company_access ?? [];
        $companies = $companyIds
            ? Company::query()->whereIn('id', $companyIds)->get(['id', 'name'])
            : collect();

        return response()->json([
            'form' => [
                ...$this->formData(),
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'role' => $user->role,
                'parent_id' => $user->parent_id,
                'parent' => $user->parent,
                'company_access' => $companyIds,
                'companies' => $companies,
                'password' => '',
            ],
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'user', 'update'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'parent_id' => $this->parentIdRules($user),
            'company_access' => ['nullable', 'array'],
            'company_access.*' => ['integer', Rule::exists('companies', 'id')],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'role_id' => $validated['role_id'],
            'parent_id' => $validated['parent_id'] ?? null,
            'company_access' => $validated['company_access'] ?? [],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
            $payload['view_password'] = $validated['password'];
        }

        $user->update($payload);
        $user->load('role:id,name');

        return response()->json([
            'id' => $user->id,
            'message' => 'User updated successfully.',
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'user', 'delete'), 403);

        if ($request->user()->is($user)) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        $user->delete();

        return response()->json([
            'deleted' => true,
            'message' => 'User deleted.',
        ]);
    }

    public function roles(Request $request): JsonResponse
    {
        abort_unless(
            Permission::can($request->user(), 'user', 'create')
            || Permission::can($request->user(), 'user', 'update'),
            403
        );

        $roles = Role::query()
            ->where('name', '!=', 'Super Admin')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($roles);
    }

    public function search(Request $request): JsonResponse
    {
        $user_id = Auth::user()->id;
        $user = User::query()->find($user_id);
        $users = User::query()
            ->when($request->query('query'), function ($query, $search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->when(function ($query) use ($user) {
                if($user->role->name !== 'Super Admin'){
                    $query->whereIn('id', $user->fullTreeIds());
                }
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'collection' => $users,
        ]);
    }

    private function parentIdRules(?User $user = null): array
    {
        $fullTreeIds = $user?->fullTreeIds() ?? [];

        return [
            'nullable',
            Rule::exists('users', 'id'),
            function (string $attribute, mixed $value, \Closure $fail) use ($fullTreeIds): void {
                if ($value && in_array((int) $value, $fullTreeIds, true)) {
                    $fail('The selected parent would create a circular hierarchy.');
                }
            },
        ];
    }

    private function formData(): array
    {
        return [
            'name' => '',
            'username' => '',
            'email' => '',
            'password' => '',
            'role_id' => '',
            'role' => null,
            'parent_id' => null,
            'parent' => null,
            'company_access' => [],
            'companies' => [],
            'roles' => Role::query()
                ->where('name', '!=', 'Super Admin')
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
