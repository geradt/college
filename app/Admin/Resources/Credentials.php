<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Credentials extends Resource
{
    public static string $slug = 'credentials';

    public static string $table = 'credentials';

    public static string $label = 'Credentials';

    public static string $singular = 'credential';

    public static string $group = 'Lookups';

    public static array $key = ['code'];

    public function fields(): array
    {
        return [
            Field::text('code', 12)->key()->label('Code'),
            Field::text('name', 80)->required(),
            Field::select('level', ['certificate' => 'Certificate', 'associate' => 'Associate', 'bachelor' => 'Bachelor'])->required(),
            Field::integer('typical_months', 0, 240),
        ];
    }

    public function children(): array
    {
        return [[Degrees::class, 'credential_code']];
    }
}
