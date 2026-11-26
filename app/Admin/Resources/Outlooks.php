<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Outlooks extends Resource
{
    public static string $slug = 'outlooks';

    public static string $table = 'outlooks';

    public static string $label = 'Job outlooks';

    public static string $singular = 'job outlook';

    public static string $group = 'Lookups';

    public function fields(): array
    {
        return [
            Field::text('id', 40)->key()->rules(['regex:/^[a-z0-9-]+$/'])->label('Id'),
            Field::text('label', 40)->required(),
            Field::integer('rank', 0, 255)->required()->help('0 is the strongest outlook.'),
        ];
    }

    public function children(): array
    {
        return [[Careers::class, 'outlook_id']];
    }
}
