<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class CareerDegree extends Resource
{
    public static string $slug = 'career-degree';

    public static string $table = 'career_degree';

    public static string $label = 'Degree to career links';

    public static string $singular = 'degree to career link';

    public static string $group = 'Links';

    public static array $key = ['degree_id', 'career_id'];

    public function fields(): array
    {
        return [
            Field::belongsTo('degree_id', 'degrees', 'name', 'id', 'credential_code')->key()->label('Degree'),
            Field::belongsTo('career_id', 'careers', 'title')->key()->label('Career'),
        ];
    }

    public function searchable(): array
    {
        return ['degree_id', 'career_id'];
    }

    public function orderBy(): array
    {
        return ['degree_id', 'asc'];
    }
}
