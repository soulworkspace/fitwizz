<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view users', 'create users', 'edit users', 'delete users', 'approve coaches',
            'view exercises', 'create exercises', 'edit exercises', 'delete exercises',
            'view screenings', 'clear screenings',
            'view settings', 'edit settings', 'view statistics',
            'view own plan', 'log workouts', 'export reports',
            'view consented clients',
        ];
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate(User::ROLE_ADMIN, 'web');
        $coach = Role::findOrCreate(User::ROLE_COACH, 'web');
        $member = Role::findOrCreate(User::ROLE_MEMBER, 'web');

        $admin->syncPermissions(Permission::all());
        $coach->syncPermissions(['view exercises', 'view consented clients']);
        $member->syncPermissions(['view exercises', 'view own plan', 'log workouts', 'export reports']);

        $this->provisionSuperAdmin($admin);
    }

    private function provisionSuperAdmin(Role $adminRole): void
    {
        ['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $password] = config('fitwise.super_admin');

        if (! $email || ! $phone || ! $password) {
            if (app()->isProduction()) {
                throw new RuntimeException('Set SUPER_ADMIN_EMAIL, SUPER_ADMIN_PHONE and SUPER_ADMIN_PASSWORD before seeding production.');
            }
            $this->command?->warn('Roles seeded; set SUPER_ADMIN_* to provision the administrator.');

            return;
        }

        if (strlen($password) < 16) {
            throw new RuntimeException('SUPER_ADMIN_PASSWORD must contain at least 16 characters.');
        }

        $admin = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'phone' => $phone, 'password' => $password, 'is_active' => true],
        );
        $admin->syncRoles($adminRole);

        $this->command?->info('Roles, permissions and the super administrator were seeded.');
    }
}
