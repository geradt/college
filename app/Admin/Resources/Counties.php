<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Counties extends Resource
{
    public static string $slug = 'counties';

    public static string $table = 'counties';

    public static string $label = 'Counties';

    public static string $singular = 'county';

    public static string $group = 'Lookups';

    public function fields(): array
    {
        return [
            Field::integer('id', 1, 99)->key()->label('Id')->help('FLDOE district number, 1 to 67.'),
            Field::text('name', 40)->required()->unique(),
            Field::text('fips_code', 5)->required()->unique()->rules(['regex:/^\\d{5}$/'])->label('FIPS code'),
            Field::belongsTo('region_id', 'regions')->required()->label('Region'),
        ];
    }

    public function children(): array
    {
        return [[Colleges::class, 'county_id'], [Campuses::class, 'county_id'], [HighSchools::class, 'county_id']];
    }
}
