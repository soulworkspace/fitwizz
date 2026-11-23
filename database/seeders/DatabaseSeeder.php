<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            SettingSeeder::class,
            ExerciseSeeder::class,
        ]);

        if (config('fitwise.demo.enabled')) {
            $this->call(DemoSeeder::class);
        }
    }
}
