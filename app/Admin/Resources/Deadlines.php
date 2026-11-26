<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Deadlines extends Resource
{
    public static string $slug = 'deadlines';

    public static string $table = 'college_deadlines';

    public static string $label = 'Deadlines';

    public static string $singular = 'deadline';

    public static string $group = 'College details';

    public function fields(): array
    {
        return [
            Field::belongsTo('college_id', 'colleges')->required()->label('College'),
            Field::select('entry_term', ['fall' => 'Fall', 'spring' => 'Spring', 'summer' => 'Summer'])->required(),
            Field::integer('entry_year', 2000, 2100)->required(),
            Field::select('kind', ['early_decision' => 'Early decision', 'early_action' => 'Early action', 'priority' => 'Priority', 'regular' => 'Regular', 'final' => 'Final'])->required(),
            Field::text('label', 60)->help('The college\'s own name for it, e.g. Early Decision II.'),
            Field::date('due_on')->required(),
            Field::url('source_url')->label('Source'),
        ];
    }

    public function columns(): array
    {
        return ['college_id', 'entry_term', 'entry_year', 'kind', 'due_on'];
    }

    public function searchable(): array
    {
        return ['college_id', 'label'];
    }

    public function orderBy(): array
    {
        return ['due_on', 'asc'];
    }

    public function title(object $row): string
    {
        return "{$row->college_id} {$row->kind} {$row->due_on}";
    }
}
