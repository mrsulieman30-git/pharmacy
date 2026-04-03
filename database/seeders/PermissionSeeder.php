<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Define Permissions
        $permissions = [
            ['name' => 'View Dashboard', 'slug' => 'view_dashboard', 'description' => 'Access main dashboard'],
            ['name' => 'View Patients', 'slug' => 'view_patients', 'description' => 'Access patient records'],
            ['name' => 'Manage Patients', 'slug' => 'manage_patients', 'description' => 'Create/Edit patient records'],
            ['name' => 'View Finance', 'slug' => 'view_finance', 'description' => 'Access revenue and billing totals'],
            ['name' => 'Manage Settings', 'slug' => 'manage_settings', 'description' => 'Update application configurations'],
            ['name' => 'Manage Users', 'slug' => 'manage_users', 'description' => 'Add/Edit staff members'],
        ];

        foreach ($permissions as $perm) {
            Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
        }

        // 2. Define Roles and Attach Permissions
        $rolesConfig = [
            'admin' => [
                'view_dashboard', 'view_patients', 'manage_patients', 'view_finance', 'manage_settings', 'manage_users'
            ],
            'doctor' => [
                'view_dashboard', 'view_patients', 'manage_patients'
            ],
            'nurse' => [
                'view_dashboard', 'view_patients', 'manage_patients'
            ],
            'receptionist' => [
                'view_dashboard', 'view_patients', 'manage_patients'
            ],
        ];

        foreach ($rolesConfig as $roleName => $slugs) {
            $role = Role::updateOrCreate(
                ['name' => $roleName], 
                ['slug' => $roleName, 'description' => ucfirst($roleName) . ' Role']
            );
            
            // Get IDs
            $permissionIds = Permission::whereIn('slug', $slugs)->pluck('id')->toArray();
            
            // Sync
            $role->permissions()->sync($permissionIds);
        }
    }
}
