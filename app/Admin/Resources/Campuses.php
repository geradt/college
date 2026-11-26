<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Campuses extends Resource
{
    public static string $slug = 'campuses';

    public static string $table = 'college_campuses';

    public static string $label = 'Campuses';

    public static string $singular = 'campus';

    public static bool $timestamps = true;

    public function fields(): array
    {
        return [
            Field::belongsTo('college_id', 'colleges')->required()->label('College'),
            Field::text('name', 120)->required(),
            Field::text('street', 120)->required(),
            Field::text('city', 80)->required(),
            Field::belongsTo('county_id', 'counties')->required()->label('County'),
            Field::text('zip', 10)->required()->label('ZIP'),
            Field::text('phone', 20),
            Field::decimal('lat', 24, 31.5)->label('Latitude'),
            Field::decimal('lon', -88, -79.5)->label('Longitude'),
            Field::integer('position', 0, 255)->required()->help('Order on the college page, 0 first.'),
        ];
    }

    public function columns(): array
    {
        return ['name', 'college_id', 'city', 'county_id', 'position'];
    }

    public function searchable(): array
    {
        return ['name', 'city', 'college_id'];
    }

    public function orderBy(): array
    {
        return ['college_id', 'asc'];
    }

    public function children(): array
    {
        return [[Media::class, 'college_campus_id']];
    }
}
