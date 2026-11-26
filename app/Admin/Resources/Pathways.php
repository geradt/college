<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Pathways extends Resource
{
    public static string $slug = 'pathways';

    public static string $table = 'degree_pathways';

    public static string $label = 'Degree pathways';

    public static string $singular = 'degree pathway';

    public static string $group = 'Links';

    public static array $key = ['from_degree_id', 'to_degree_id'];

    public function fields(): array
    {
        return [
            Field::belongsTo('from_degree_id', 'degrees', 'name', 'id', 'credential_code')->key()->label('From degree'),
            Field::belongsTo('to_degree_id', 'degrees', 'name', 'id', 'credential_code')->key()->label('Leads to')->rules(['different:from_degree_id']),
            Field::text('note'),
        ];
    }

    public function searchable(): array
    {
        return ['from_degree_id', 'to_degree_id', 'note'];
    }

    public function orderBy(): array
    {
        return ['from_degree_id', 'asc'];
    }
}
