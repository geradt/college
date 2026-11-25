<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\ReadsSourceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Florida high schools, keyed on FLDOE's district and school numbers so a
 * school's id, which students point at, survives a reseed. Schools are never
 * deleted here, so users.high_school_id stays valid.
 */
class HighSchoolSeeder extends Seeder
{
    use ReadsSourceData;

    public function run(): void
    {
        $now = now();
        $rows = array_map(fn ($h) => [
            'district_number' => (int) $h['district_id'],
            'school_number' => $h['school_number'],
            'name' => $h['name'],
            'city' => $h['city'],
            'county_id' => $h['county_id'],
            'lat' => $h['lat'],
            'lon' => $h['lon'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->source('high-schools.json', 'schools'));

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('high_schools')->upsert($chunk, ['district_number', 'school_number'],
                ['name', 'city', 'county_id', 'lat', 'lon', 'updated_at']);
        }
    }
}
