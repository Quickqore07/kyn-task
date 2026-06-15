<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Services\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'role', 'index'), 403);

        $roles = Role::query()
            ->select(['id', 'name', 'permission', 'created_at', 'updated_at'])
            ->where('name', '!=', 'admin')
            ->where('name', '!=', 'Super Admin')
            ->withCount('users')
            ->filter();

        $roles->getCollection()->transform(function (Role $role) {
            $role->deletable = !$role->users_count;

            return $role;
        });

        return response()->json([
            'collection' => $roles,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'role', 'create'), 403);

        return response()->json([
            'form' => $this->formData(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'role', 'create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permission' => ['required', 'array'],
        ]);

        $role = Role::query()->create([
            'name' => $validated['name'],
            'permission' => Permission::fromRequest($validated['permission']),
        ]);

        return response()->json([
            'id' => $role->id,
            'message' => 'Role created successfully.',
        ], 201);
    }

    public function show(Request $request, Role $role): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'role', 'show'), 403);

        $role->loadCount('users');
        $role->not_deletable = $role->users_count > 0;

        $role->is_admin = $role->name === 'admin' || $role->name === 'Super Admin';
        if($role->is_admin){
            return response()->json([
                'model' => null,
                'message' => 'You are not authorized to view this role.',
            ], 403);
        }

        return response()->json([
            'model' => [
                'id' => $role->id,
                'name' => $role->name,
                'permission' => Permission::merge($role->permission),
                'users_count' => $role->users_count,
                'created_at' => $role->created_at,
                'updated_at' => $role->updated_at,
                'not_deletable' => $role->not_deletable,
            ],
        ]);
    }

    public function edit(Request $request, Role $role): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'role', 'update'), 403);

        return response()->json([
            'form' => [
                ...$this->formData(),
                'name' => $role->name,
                'permission' => Permission::merge($role->permission),
            ],
        ]);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'role', 'update'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'permission' => ['required', 'array'],
        ]);

        $role->update([
            'name' => $validated['name'],
            'permission' => Permission::fromRequest($validated['permission']),
        ]);

        return response()->json([
            'id' => $role->id,
            'message' => 'Role updated successfully.',
        ]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        abort_unless(Permission::can($request->user(), 'role', 'delete'), 403);

        if ($role->users()->exists()) {
            return response()->json(['message' => 'Cannot delete a role that is assigned to users.'], 422);
        }

        $role->delete();

        return response()->json([
            'deleted' => true,
            'message' => 'Role deleted.',
        ]);
    }

    public function permissionSchema(): JsonResponse
    {
        return response()->json(Permission::schema());
    }

    private function formData(): array
    {
        return [
            'name' => '',
            'permission' => Permission::merge(null),
        ];
    }

    public function search(Request $request): JsonResponse
    {
        $roles = Role::query()
            ->where('name', '!=', 'Super Admin')
            ->when($request->query('query'), function ($query, $search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name']);

        return response()->json([
            'collection' => $roles,
        ]);
    }
}
