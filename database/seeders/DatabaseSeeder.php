<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RbacSeeder::class, InstituteSeeder::class]);
        if (! app()->environment('production')) {
            $this->call(DemoSeeder::class);
        }
    }
}
