<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\ReadsSourceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Degrees, careers, the links between them, 2+2 pathways, and each college's
 * programs. career-picks.json isn't read here: scripts/link-careers.py has
 * already folded the picks into degrees.json.
 */
class DegreeSeeder extends Seeder
{
    use ReadsSourceData;

    public function run(): void
    {
        $degrees = $this->source('degrees.json', 'degrees');

        $this->sync('degrees', array_map(fn ($d) => [
            'id' => $d['id'],
            'name' => $d['name'],
            'credential_code' => $d['credential_code'],
            'field_id' => $d['field_id'],
            'duration_label' => $d['duration_label'],
            'duration_min_months' => $d['duration_min_months'],
            'duration_max_months' => $d['duration_max_months'],
            'why' => $d['why'],
        ], $degrees));

        $this->sync('careers', array_map(fn ($c) => [
            'id' => $c['id'],
            'title' => $c['title'],
            'soc_code' => $c['soc_code'],
            'pay_low' => $c['pay_low'],
            'pay_median' => $c['pay_median'],
            'pay_high' => $c['pay_high'],
            'pay_year' => $c['pay_year'],
            'pay_area' => $c['pay_area'],
            'pay_hourly' => $c['pay_hourly'],
            'outlook_id' => $c['outlook_id'],
            'outlook_note' => $c['outlook_note'],
            'description' => $c['description'],
            'day_description' => $c['day_description'],
        ], $this->source('careers.json', 'careers')));

        DB::table('career_degree')->delete();
        DB::table('degree_pathways')->delete();
        $links = $pathways = [];
        foreach ($degrees as $d) {
            foreach (array_unique($d['careers']) as $careerId) {
                $links[] = ['degree_id' => $d['id'], 'career_id' => $careerId];
            }
            foreach (array_unique($d['next_degrees']) as $to) {
                $pathways[] = ['from_degree_id' => $d['id'], 'to_degree_id' => $to, 'note' => null];
            }
        }
        $this->insertChunked('career_degree', $links);
        $this->insertChunked('degree_pathways', $pathways);

        DB::table('college_programs')->delete();
        $colleges = $this->collegeIdsByName();
        $now = now();
        $this->insertChunked('college_programs', array_map(fn ($p) => [
            'college_id' => $this->collegeId($colleges, $p['college'], 'college-programs.json'),
            'degree_id' => $p['degree_id'],
            'name' => $p['name'],
            'credential' => $p['credential'],
            'department' => $p['department'],
            'credits' => $p['credits'],
            'url' => $p['url'],
            'description' => $p['description'],
            'online' => $p['online'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->source('college-programs.json', 'programs')));
    }
}
