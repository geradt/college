<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Sectors extends Resource
{
    public static string $slug = 'sectors';

    public static string $table = 'sectors';

    public static string $label = 'Sectors';

    public static string $singular = 'sector';

    public static string $group = 'Lookups';

    public function fields(): array
    {
        return [
            Field::text('id', 40)->key()->rules(['regex:/^[a-z0-9-]+$/'])->label('Id'),
            Field::text('label', 40)->required(),
            Field::text('short_label', 20)->required(),
            Field::select('control', ['public' => 'Public', 'private' => 'Private'])->required(),
            Field::integer('position', 0, 255)->required(),
        ];
    }

    public function children(): array
    {
        return [[Colleges::class, 'sector_id']];
    }
}
