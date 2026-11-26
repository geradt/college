<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Regions extends Resource
{
    public static string $slug = 'regions';

    public static string $table = 'regions';

    public static string $label = 'Regions';

    public static string $singular = 'region';

    public static string $group = 'Lookups';

    public function fields(): array
    {
        return [
            Field::text('id', 40)->key()->rules(['regex:/^[a-z0-9-]+$/'])->label('Id'),
            Field::text('name', 40)->required()->unique(),
        ];
    }

    public function children(): array
    {
        return [[Counties::class, 'region_id']];
    }
}
