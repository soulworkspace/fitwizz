<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class, // roles + super admin (SUPER_ADMIN_* in .env)
            SettingSeeder::class,
            ExerciseSeeder::class,
            ExerciseMediaSeeder::class,
        ]);

        // Test accounts (member, coach, extra members). Controlled by FITWIZZ_DEMO; never enable on a live site with real users.
        if (config('fitwizz.demo.enabled')) {
            $this->call(DemoSeeder::class);
        }
    }
}
