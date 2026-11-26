<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Events extends Resource
{
    public static string $slug = 'events';

    public static string $table = 'college_events';

    public static string $label = 'Events';

    public static string $singular = 'event';

    public static string $group = 'College details';

    public function fields(): array
    {
        return [
            Field::belongsTo('college_id', 'colleges')->required()->label('College'),
            Field::select('kind', ['open_house' => 'Open house', 'visit_day' => 'Visit day'])->required(),
            Field::text('title', 120)->required(),
            Field::datetime('starts_at')->required(),
            Field::datetime('ends_at')->rules(['after:starts_at']),
            Field::url('url')->label('Sign-up page'),
        ];
    }

    public function columns(): array
    {
        return ['title', 'college_id', 'kind', 'starts_at'];
    }

    public function searchable(): array
    {
        return ['title', 'college_id'];
    }

    public function orderBy(): array
    {
        return ['starts_at', 'desc'];
    }
}
