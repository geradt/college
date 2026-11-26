<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(CatalogSeeder::class);

        // Demo sign-ins and the admin, e.g. maya.delgado@example.com / password
        if (! app()->isProduction()) {
            $this->call(DemoUserSeeder::class);
        }
    }
}
