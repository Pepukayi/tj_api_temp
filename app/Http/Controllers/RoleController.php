<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Http\Request;
use App\Enums\RoleName;

class RoleController extends Controller
{
    /**
     * Return a list of roles with their permissions.
     */
    public function index(Request $request): JsonResponse
    {
        $roles = Role::with('permissions')->get()->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name'),
            ];
        });

        return response()->json($roles);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $role = Role::create(['name' => $data['name']]);

        if (! empty($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return response()->json(['id' => $role->id, 'name' => $role->name], 201);
    }

    public function show(Role $role): JsonResponse
    {
        $role->load('permissions');
        return response()->json([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name'),
        ]);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'name' => 'sometimes|required|string|unique:roles,name,' . $role->id,
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        if (isset($data['name'])) {
            $role->name = $data['name'];
            $role->save();
        }

        if (array_key_exists('permissions', $data)) {
            $role->syncPermissions($data['permissions'] ?? []);
        }

        return response()->json(['id' => $role->id, 'name' => $role->name]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($role->name === RoleName::SYSTEM_ADMIN->value) {
            return response()->json(['message' => 'Cannot delete System Admin role'], 422);
        }

        $role->delete();

        return response()->json(['message' => 'Role deleted']);
    }
}
