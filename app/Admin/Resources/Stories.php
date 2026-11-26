<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Stories extends Resource
{
    public static string $slug = 'stories';

    public static string $table = 'degree_stories';

    public static string $label = 'Graduate stories';

    public static string $singular = 'graduate story';

    public static string $group = 'College details';

    public function fields(): array
    {
        return [
            Field::belongsTo('degree_id', 'degrees')->required()->label('Degree'),
            Field::text('person_name', 80)->required(),
            Field::text('hometown', 80)->required(),
            Field::belongsTo('college_id', 'colleges')->label('College'),
            Field::integer('grad_year', 1950, 2100),
            Field::textarea('quote')->required(),
            Field::text('current_role', 160)->required(),
            Field::integer('position', 0, 255)->required(),
        ];
    }

    public function columns(): array
    {
        return ['person_name', 'degree_id', 'college_id', 'current_role'];
    }

    public function searchable(): array
    {
        return ['person_name', 'degree_id', 'college_id'];
    }

    public function title(object $row): string
    {
        return $row->person_name;
    }
}
