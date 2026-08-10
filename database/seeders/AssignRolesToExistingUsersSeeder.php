<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;

class AssignRolesToExistingUsersSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = RoleName::ADMIN->value;
        $sysAdminRole = RoleName::SYSTEM_ADMIN->value;

        User::where('email', 'pesto.chitondo@gmail.com')
            ->first()?->assignRole($adminRole);

        // User::where('email', 'pepukayi@zaziri.com')
        //     ->first()?->assignRole($sysAdminRole);

        User::whereDoesntHave('roles')->each(function (User $user) use ($sysAdminRole): void {
            $user->assignRole($sysAdminRole);
        });
    }
}
