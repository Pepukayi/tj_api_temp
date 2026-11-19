<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Http\Request;
use App\Enums\RoleName;
use Illuminate\Support\Facades\Log;

class RoleController extends Controller
{
    /**
     * Return a list of roles with their permissions.
     */
    public function index(Request $request): JsonResponse
    {
        Log::debug(__METHOD__ . ' - listing RBAC roles');
        $roles = Role::with('permissions')->get()->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name'),
            ];
        });

        Log::debug(__METHOD__ . ' - listed RBAC roles', ['count' => $roles->count()]);
        return response()->json($roles);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            Log::warning(__METHOD__ . ' - forbidden role creation attempt', ['user_id' => $user?->id]);
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        Log::debug(__METHOD__ . ' - creating role', ['fields' => array_keys($data)]);
        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => $this->permissionGuard($data['permissions'] ?? []),
        ]);

        if (! empty($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        Log::debug(__METHOD__ . ' - created role', ['role_id' => $role->id, 'permission_count' => count($data['permissions'] ?? [])]);
        return response()->json(['id' => $role->id, 'name' => $role->name], 201);
    }

    public function show(Role $role): JsonResponse
    {
        Log::debug(__METHOD__ . ' - loading role', ['role_id' => $role->id]);
        $role->load('permissions');
        Log::debug(__METHOD__ . ' - loaded role', ['role_id' => $role->id]);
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
            Log::warning(__METHOD__ . ' - forbidden role update attempt', ['user_id' => $user?->id, 'role_id' => $role->id]);
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'name' => 'sometimes|required|string|unique:roles,name,' . $role->id,
            'permissions' => 'sometimes|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        Log::debug(__METHOD__ . ' - updating role', ['role_id' => $role->id, 'fields' => array_keys($data)]);
        if (isset($data['name'])) {
            $role->name = $data['name'];
            $role->save();
        }

        if (array_key_exists('permissions', $data)) {
            $names = $data['permissions'] ?? [];
            $guard = $this->permissionGuard($names);
            if ($role->guard_name !== $guard) {
                $role->guard_name = $guard;
                $role->save();
            }
            $role->syncPermissions($names);
        }

        Log::debug(__METHOD__ . ' - updated role', ['role_id' => $role->id]);
        $role->load('permissions');

        return response()->json([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name'),
        ]);
    }

    /**
     * Permissions are stored on the application guard. A role created under
     * another guard, such as sanctum, has to use that same guard before
     * Spatie will attach the permission.
     */
    private function permissionGuard(array $names): string
    {
        $guard = Permission::query()->whereIn('name', $names)->value('guard_name');

        return $guard ?: config('auth.defaults.guard');
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            Log::warning(__METHOD__ . ' - forbidden role deletion attempt', ['user_id' => $user?->id, 'role_id' => $role->id]);
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($role->name === RoleName::SYSTEM_ADMIN->value) {
            Log::warning(__METHOD__ . ' - rejected System Admin role deletion', ['user_id' => $user->id, 'role_id' => $role->id]);
            return response()->json(['message' => 'Cannot delete System Admin role'], 422);
        }

        Log::debug(__METHOD__ . ' - deleting role', ['role_id' => $role->id]);
        $role->delete();

        Log::debug(__METHOD__ . ' - deleted role', ['role_id' => $role->id]);
        return response()->json(['message' => 'Role deleted']);
    }
}
