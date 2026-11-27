<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\ReadsSourceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** The national SAT, ACT and CLT calendar, from test-dates.json. Nothing points at it, so it is replaced. */
class TestDateSeeder extends Seeder
{
    use ReadsSourceData;

    public function run(): void
    {
        $now = now();
        DB::table('test_dates')->delete();
        $this->insertChunked('test_dates', array_map(fn ($t) => [
            'test' => $t['test'],
            'test_on' => $t['test_on'],
            'register_by' => $t['register_by'],
            'late_register_by' => $t['late_register_by'],
            'scores_by' => $t['scores_by'],
            'note' => $t['note'],
            'source_url' => $t['source_url'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->source('test-dates.json', 'test_dates')));
    }
}
