<?php

namespace Database\Seeders;

use App\Support\Catalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Loads everything students browse from docs/source-data. Safe to rerun:
 * rows keyed by id are upserted, so saved colleges and degrees survive, and
 * anything removed from the source is removed here too.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([
                LookupSeeder::class,
                CollegeSeeder::class,
                HighSchoolSeeder::class,
                DegreeSeeder::class,
                CollegeDetailSeeder::class,
                TestDateSeeder::class,
            ]);
        });

        Catalog::forget();
    }
}
