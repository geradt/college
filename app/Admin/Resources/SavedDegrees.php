<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class SavedDegrees extends Resource
{
    public static string $slug = 'saved-degrees';

    public static string $table = 'saved_degrees';

    public static string $label = 'Saved degrees';

    public static string $singular = 'saved degree';

    public static string $group = 'People';

    public static array $key = ['user_id', 'degree_id'];

    public static bool $timestamps = true;

    public static bool $catalog = false;

    public function fields(): array
    {
        return [
            Field::belongsTo('user_id', 'users', 'email')->key()->label('User'),
            Field::belongsTo('degree_id', 'degrees')->key()->label('Degree'),
            Field::datetime('created_at')->readonly()->label('Saved'),
        ];
    }

    public function searchable(): array
    {
        return ['degree_id'];
    }

    public function orderBy(): array
    {
        return ['created_at', 'desc'];
    }
}
