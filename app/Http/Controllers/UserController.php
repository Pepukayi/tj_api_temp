<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * List users with their roles.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeSystemAdmin($request->user());

        Log::debug(__METHOD__ . ' - listing users with roles', ['actor_id' => $request->user()->id]);
        $users = User::with('roles')->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
            ];
        });

        Log::debug(__METHOD__ . ' - listed users with roles', ['actor_id' => $request->user()->id, 'count' => $users->count()]);
        return response()->json($users);
    }

    /**
     * Show a single user with roles.
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorizeSystemAdmin($request->user());

        Log::debug(__METHOD__ . ' - loading user roles', ['actor_id' => $request->user()->id, 'user_id' => $user->id]);
        $user->load('roles');
        Log::debug(__METHOD__ . ' - loaded user roles', ['actor_id' => $request->user()->id, 'user_id' => $user->id]);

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
            Log::warning(__METHOD__ . ' - role not found for assignment', ['actor_id' => $request->user()->id, 'user_id' => $user->id]);
            return response()->json(['message' => 'Role not found'], 404);
        }

        Log::debug(__METHOD__ . ' - assigning role to user', ['actor_id' => $request->user()->id, 'user_id' => $user->id, 'role_id' => $role->id]);
        $user->assignRole($role->name);

        Log::debug(__METHOD__ . ' - assigned role to user', ['actor_id' => $request->user()->id, 'user_id' => $user->id, 'role_id' => $role->id]);
        return response()->json(['message' => 'Role assigned', 'roles' => $user->roles->pluck('name')]);
    }

    protected function authorizeSystemAdmin($user): void
    {
        if (! $user || ! $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            Log::warning(__METHOD__ . ' - forbidden user administration attempt', ['user_id' => $user?->id]);
            abort(403, 'Forbidden');
        }
    }
}
