<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class SavedColleges extends Resource
{
    public static string $slug = 'saved-colleges';

    public static string $table = 'saved_colleges';

    public static string $label = 'Saved colleges';

    public static string $singular = 'saved college';

    public static string $group = 'People';

    public static array $key = ['user_id', 'college_id'];

    public static bool $timestamps = true;

    public static bool $catalog = false;

    public function fields(): array
    {
        return [
            Field::belongsTo('user_id', 'users', 'email')->key()->label('User'),
            Field::belongsTo('college_id', 'colleges')->key()->label('College'),
            Field::datetime('created_at')->readonly()->label('Saved'),
        ];
    }

    public function searchable(): array
    {
        return ['college_id'];
    }

    public function orderBy(): array
    {
        return ['created_at', 'desc'];
    }
}
