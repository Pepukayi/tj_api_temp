<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * List users with their roles.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeSystemAdmin($request->user());

        $users = User::with('roles')->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
            ];
        });

        return response()->json($users);
    }

    /**
     * Show a single user with roles.
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorizeSystemAdmin($request->user());

        $user->load('roles');

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roles->pluck('name'),
        ]);
    }

    /**
     * Assign a role to a user. Accepts `role` (role name).
     */
    public function assignRole(Request $request, User $user): JsonResponse
    {
        $this->authorizeSystemAdmin($request->user());

        $data = $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        $roleName = $data['role'];

        $role = Role::where('name', $roleName)->first();
        if (! $role) {
            return response()->json(['message' => 'Role not found'], 404);
        }

        $user->assignRole($role->name);

        return response()->json(['message' => 'Role assigned', 'roles' => $user->roles->pluck('name')]);
    }

    protected function authorizeSystemAdmin($user): void
    {
        if (! $user || ! $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            abort(403, 'Forbidden');
        }
    }
}
