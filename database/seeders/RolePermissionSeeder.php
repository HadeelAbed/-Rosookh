<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // User management
            'view users',
            'create users',
            'edit users',
            'delete users',
            'manage roles',

            // Quran content
            'view quran',
            'manage quran content',
            'manage recitations',
            'manage audio files',

            // Memorization
            'create plans',
            'edit own plans',
            'view all plans',
            'manage sessions',
            'view progress',

            // Children
            'manage children',
            'link children',
            'view child progress',

            // Admin
            'access admin panel',
            'manage settings',
            'view reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $parent = Role::firstOrCreate(['name' => 'parent', 'guard_name' => 'web']);
        $adult = Role::firstOrCreate(['name' => 'adult', 'guard_name' => 'web']);
        $child = Role::firstOrCreate(['name' => 'child', 'guard_name' => 'web']);

        // Assign permissions to roles
        $admin->givePermissionTo(Permission::all());

        $parent->givePermissionTo([
            'view users',
            'view quran',
            'create plans',
            'edit own plans',
            'manage sessions',
            'view progress',
            'manage children',
            'link children',
            'view child progress',
        ]);

        $adult->givePermissionTo([
            'view quran',
            'create plans',
            'edit own plans',
            'manage sessions',
            'view progress',
        ]);

        $child->givePermissionTo([
            'view quran',
            'manage sessions', // Their own sessions
            'view progress',   // Their own progress
        ]);

        $this->command->info('Roles and permissions seeded successfully.');
    }
}
