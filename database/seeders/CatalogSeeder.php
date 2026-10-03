<?php

namespace Database\Seeders;

use App\Models\Career;
use App\Models\College;
use App\Models\Degree;
use App\Models\HighSchool;
use App\Support\Catalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Loads the Florida dataset exported from the design prototype
 * (database/data/florida.json). Salary and outlook figures are realistic
 * placeholders, not live state wage records.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/florida.json')), true, flags: JSON_THROW_ON_ERROR);
        $money = fn ($s) => (int) preg_replace('/[^0-9]/', '', (string) $s);

        DB::transaction(function () use ($data, $money) {
            foreach ($data['colleges'] as $c) {
                College::updateOrCreate(['id' => $c['id']], [
                    'name' => $c['name'],
                    'short' => $c['short'],
                    'type' => $c['type'],
                    'city' => $c['city'],
                    'region' => $c['region'],
                    'lat' => $c['lat'],
                    'lon' => $c['lon'],
                    'students' => $money($c['students']),
                    'setting' => $c['setting'],
                    'tuition' => $money($c['cost']),
                    'admit' => $c['admit'],
                    'vibe' => $c['vibe'],
                    'housing' => $c['housing'],
                ]);
            }

            foreach ($data['careers'] as $c) {
                $median = $money($c['flMedian']);
                Career::updateOrCreate(['id' => $c['id']], [
                    'title' => $c['title'],
                    'fl_median' => $median,
                    // every wage is a range: a single figure reads as a promise
                    'pay_low' => $c['payLow'] ?? (int) round($median * 0.74, -2),
                    'pay_high' => $c['payHigh'] ?? (int) round($median * 1.38, -2),
                    'growth' => $c['growth'],
                    'description' => $c['desc'],
                    'day' => $c['day'],
                ]);
            }

            $collegeIds = College::pluck('id')->flip();
            $careerIds = Career::pluck('id')->flip();

            foreach ($data['degrees'] as $d) {
                $degree = Degree::updateOrCreate(['id' => $d['id']], [
                    'name' => $d['name'],
                    'credential' => $d['credential'],
                    'field' => $d['field'],
                    'years' => $d['years'],
                    'why' => $d['why'],
                    'courses' => $d['courses'],
                    'story' => $d['story'] ?? null,
                ]);

                $degree->colleges()->sync(collect($d['colleges'])->unique()->filter(fn ($id) => $collegeIds->has($id))
                    ->values()->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]]));
                $degree->careers()->sync(collect($d['careers'])->unique()->filter(fn ($id) => $careerIds->has($id))
                    ->values()->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]]));
            }

            HighSchool::query()->delete();
            HighSchool::insert(array_map(fn ($h) => [
                'name' => $h['name'], 'city' => $h['city'], 'lat' => $h['lat'], 'lon' => $h['lon'],
            ], $data['highSchools']));
        });

        Catalog::forget();
    }
}
