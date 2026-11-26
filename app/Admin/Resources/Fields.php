<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Fields extends Resource
{
    public static string $slug = 'fields';

    public static string $table = 'fields';

    public static string $label = 'Fields';

    public static string $singular = 'field';

    public static string $group = 'Lookups';

    public function fields(): array
    {
        return [
            Field::text('id', 40)->key()->rules(['regex:/^[a-z0-9-]+$/'])->label('Id'),
            Field::text('name', 40)->required()->unique(),
            Field::integer('position', 0, 255)->required(),
        ];
    }

    public function children(): array
    {
        return [[Degrees::class, 'field_id']];
    }
}
