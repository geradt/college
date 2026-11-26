<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use Illuminate\Support\Facades\DB;

class HighSchools extends Resource
{
    public static string $slug = 'high-schools';

    public static string $table = 'high_schools';

    public static string $label = 'High schools';

    public static string $singular = 'high school';

    public static bool $timestamps = true;

    public static bool $catalog = false;

    public function fields(): array
    {
        return [
            Field::integer('district_number', 1, 99)->required()->help('FLDOE district number.'),
            Field::text('school_number', 4)->required()->rules(['regex:/^\d{4}$/'])->help('FLDOE school number, 4 digits.'),
            Field::text('name', 120)->required(),
            Field::text('city', 80)->required(),
            Field::belongsTo('county_id', 'counties')->required()->label('County'),
            Field::decimal('lat', 24, 31.5)->required()->label('Latitude'),
            Field::decimal('lon', -88, -79.5)->required()->label('Longitude'),
        ];
    }

    public function columns(): array
    {
        return ['name', 'city', 'county_id', 'district_number', 'school_number'];
    }

    public function searchable(): array
    {
        return ['name', 'city', 'school_number'];
    }

    public function orderBy(): array
    {
        return ['name', 'asc'];
    }

    public function check(array $data, ?object $row): array
    {
        $taken = DB::table('high_schools')
            ->where('district_number', $data['district_number'])->where('school_number', $data['school_number'])
            ->when($row, fn ($q) => $q->where('id', '!=', $row->id))->exists();

        return $taken ? ['school_number' => 'Another school already has this district and school number.'] : [];
    }
}
