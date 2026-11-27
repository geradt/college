<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Colleges extends Resource
{
    public static string $slug = 'colleges';

    public static string $table = 'colleges';

    public static string $label = 'Colleges';

    public static string $singular = 'college';

    public static bool $timestamps = true;

    public function fields(): array
    {
        return [
            Field::text('id', 40)->key()->rules(['regex:/^[a-z0-9-]+$/'])->label('Id')->help('Lowercase slug used in the URL, e.g. uf. Can\'t be changed later.'),
            Field::text('name', 120)->required(),
            Field::text('short_name', 20)->required(),
            Field::belongsTo('sector_id', 'sectors', 'label')->required()->label('Sector'),
            Field::text('city', 80)->required(),
            Field::belongsTo('county_id', 'counties')->required()->label('County'),
            Field::text('street', 120),
            Field::text('zip', 10)->label('ZIP'),
            Field::text('phone', 20),
            Field::url('website_url')->label('Website'),
            Field::decimal('lat', 24, 31.5)->required()->label('Latitude'),
            Field::decimal('lon', -88, -79.5)->required()->label('Longitude'),
            Field::integer('enrollment'),
            Field::integer('undergrad_enrollment'),
            Field::text('setting', 40)->help('e.g. City: Large'),
            Field::integer('tuition_in_state')->help('Tuition plus required fees, full-time undergrad, dollars a year.'),
            Field::integer('tuition_out_of_state'),
            Field::text('tuition_year', 7)->rules(['regex:/^\d{4}-\d{2}$/'])->help('Academic year, e.g. 2025-26.'),
            Field::url('net_price_calculator_url')->label('Net price calculator'),
            Field::decimal('admit_rate', 0, 100)->help('Percent. Leave blank for open admission.'),
            Field::decimal('avg_gpa', 0, 5)->label('Average GPA'),
            Field::boolean('open_admission'),
            Field::boolean('rolling_admission'),
            Field::select('test_policy', ['required' => 'Required', 'optional' => 'Optional', 'not_required' => 'Not required'])->label('Test scores')->help('SAT, ACT or CLT to apply. Optional means a student can apply without one. Leave blank if unknown.'),
            Field::textarea('vibe')->required(),
            Field::textarea('housing'),
        ];
    }

    public function columns(): array
    {
        return ['name', 'id', 'sector_id', 'city', 'enrollment'];
    }

    public function searchable(): array
    {
        return ['id', 'name', 'short_name', 'city'];
    }

    public function orderBy(): array
    {
        return ['name', 'asc'];
    }

    /** Open admission means no admit rate or GPA to report; the pages say "Open admission" instead. */
    public function check(array $data, ?object $row): array
    {
        $errors = [];
        if (! empty($data['open_admission'])) {
            foreach (['admit_rate' => 'admit rate', 'avg_gpa' => 'average GPA'] as $field => $name) {
                if (($data[$field] ?? null) !== null && $data[$field] !== '') {
                    $errors[$field] = "Open-admission colleges have no {$name}. Leave it blank.";
                }
            }
        }

        return $errors;
    }

    public function children(): array
    {
        return [
            [Campuses::class, 'college_id'],
            [Programs::class, 'college_id'],
            [Media::class, 'college_id'],
            [Deadlines::class, 'college_id'],
            [Events::class, 'college_id'],
            [Strengths::class, 'college_id'],
            [Stories::class, 'college_id'],
        ];
    }
}
