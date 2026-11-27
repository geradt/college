<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

/** The national SAT, ACT and CLT calendar the plan page shows. Not part of the cached catalog. */
class TestDates extends Resource
{
    public static string $slug = 'test-dates';

    public static string $table = 'test_dates';

    public static string $label = 'Test dates';

    public static string $singular = 'test date';

    public static string $group = 'College details';

    public static array $key = ['test', 'test_on'];

    public static bool $timestamps = true;

    public static bool $catalog = false;

    public function fields(): array
    {
        return [
            Field::select('test', ['sat' => 'SAT', 'act' => 'ACT', 'clt' => 'CLT'])->key(),
            Field::date('test_on')->key()->label('Test day'),
            Field::date('register_by')->label('Register by')->help('Leave blank until the test maker publishes it.'),
            Field::date('late_register_by')->label('Late registration by'),
            Field::date('scores_by')->label('Scores out by')->help('The day scores are released to students.'),
            Field::text('note', 160)->help('Shown to students, e.g. "Projected date. ACT says it may change."'),
            Field::url('source_url')->label('Source'),
        ];
    }

    public function columns(): array
    {
        return ['test', 'test_on', 'register_by', 'scores_by'];
    }

    public function searchable(): array
    {
        return ['test', 'note'];
    }

    public function orderBy(): array
    {
        return ['test_on', 'asc'];
    }

    public function title(object $row): string
    {
        return strtoupper($row->test).' '.$row->test_on;
    }
}
