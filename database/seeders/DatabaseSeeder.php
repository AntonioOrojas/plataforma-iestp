<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RbacSeeder::class, PlatformSeeder::class]);
        // Las 8 IESTP del TDR + datos demo solo si se piden (SEED_DEMO); por defecto en producción no.
        if (config('branding.seed_demo')) {
            $this->call([InstituteSeeder::class, DemoSeeder::class]);
        }
    }
}
