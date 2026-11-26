<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Programs extends Resource
{
    public static string $slug = 'programs';

    public static string $table = 'college_programs';

    public static string $label = 'Programs';

    public static string $singular = 'program';

    public static bool $timestamps = true;

    public function fields(): array
    {
        return [
            Field::belongsTo('college_id', 'colleges')->required()->label('College'),
            Field::belongsTo('degree_id', 'degrees', 'name', 'id', 'credential_code')->required()->label('Degree'),
            Field::text('name', 160)->required()->help('As the school names it, including any track.'),
            Field::text('credential', 80)->required()->help('As the school prints it, e.g. B.S.E.E.'),
            Field::text('department', 120),
            Field::integer('credits', 0, 300),
            Field::url('url')->label('Program page'),
            Field::textarea('description')->help('One or two sentences in our own words.'),
            Field::select('online', ['1' => 'Yes', '0' => 'No'])->help('Blank when the school doesn\'t say.'),
        ];
    }

    public function columns(): array
    {
        return ['name', 'college_id', 'degree_id', 'credential', 'online'];
    }

    public function searchable(): array
    {
        return ['name', 'college_id', 'degree_id', 'department'];
    }

    public function orderBy(): array
    {
        return ['college_id', 'asc'];
    }
}
