<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\ReadsSourceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Colleges (the main campus) and their branch campuses, from colleges.json. */
class CollegeSeeder extends Seeder
{
    use ReadsSourceData;

    public function run(): void
    {
        $colleges = $this->source('colleges.json', 'colleges');

        $this->sync('colleges', array_map(fn ($c) => [
            'id' => $c['id'],
            'name' => $c['name'],
            'short_name' => $c['short_name'],
            'sector_id' => $c['sector'],
            'city' => $c['city'],
            'county_id' => $c['county_id'],
            'street' => $c['street'],
            'zip' => $c['zip'],
            'phone' => $c['phone'],
            'website_url' => $c['website'],
            'lat' => $c['lat'],
            'lon' => $c['lon'],
            'enrollment' => $c['student_count'],
            'undergrad_enrollment' => $c['undergrad_count'],
            'setting' => $c['setting'],
            'tuition_in_state' => $c['tuition_in_state'],
            'tuition_out_of_state' => $c['tuition_out_of_state'],
            'tuition_year' => $c['tuition_year'],
            'net_price_calculator_url' => $c['net_price_calculator_url'],
            'admit_rate' => $c['admit_rate'],
            'avg_gpa' => $c['avg_gpa'],
            'open_admission' => (bool) $c['open_admission'],
            'rolling_admission' => (bool) $c['rolling_admission'],
            'test_policy' => $c['test_policy'],
            'vibe' => $c['vibe'],
            'housing' => $c['housing'],
        ], $colleges));

        // Nothing but college_media points at a campus, and CollegeDetailSeeder
        // reloads media after this, so campuses are simply replaced.
        DB::table('college_campuses')->delete();
        $now = now();
        $rows = [];
        foreach ($colleges as $c) {
            foreach ($c['locations'] ?? [] as $i => $l) {
                $rows[] = [
                    'college_id' => $c['id'],
                    'name' => self::campusName($c['name'], $l['name']),
                    'street' => $l['street'],
                    'city' => $l['city'],
                    'county_id' => $l['county_id'],
                    'zip' => $l['zip'],
                    'phone' => $l['phone'],
                    'lat' => $l['lat'],
                    'lon' => $l['lon'],
                    'position' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        $this->insertChunked('college_campuses', $rows);
    }

    /** "Miami Dade College: Kendall Campus" is stored as "Kendall Campus". */
    public static function campusName(string $college, string $location): string
    {
        $prefix = "{$college}: ";
        if (! str_starts_with($location, $prefix)) {
            throw new RuntimeException("colleges.json: location '{$location}' doesn't start with '{$prefix}'");
        }

        return substr($location, strlen($prefix));
    }
}
