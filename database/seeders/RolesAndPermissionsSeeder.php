<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (PermissionCatalog::roles() as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        $this->seedUsers();
    }

    private function seedUsers(): void
    {
        $users = [
            ['name' => 'مدير النظام', 'email' => 'admin@maggadit.ly', 'role' => 'super_admin'],
            ['name' => 'سارة المهدي', 'email' => 'hr@maggadit.ly', 'role' => 'admin'],
            ['name' => 'خالد الفيتوري', 'email' => 'hr.manager@maggadit.ly', 'role' => 'hr_manager'],
            ['name' => 'عمر الزوي', 'email' => 'branch@maggadit.ly', 'role' => 'branch_manager'],
            ['name' => 'نور الشريف', 'email' => 'supervisor@maggadit.ly', 'role' => 'supervisor'],
            ['name' => 'أحمد بن علي', 'email' => 'employee@maggadit.ly', 'role' => 'employee'],
        ];

        foreach ($users as $data) {
            $user = User::query()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'locale' => 'ar',
                ],
            );

            if (! $user->hasRole($data['role'])) {
                $user->assignRole($data['role']);
            }
        }
    }
}
