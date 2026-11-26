<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Careers extends Resource
{
    public static string $slug = 'careers';

    public static string $table = 'careers';

    public static string $label = 'Careers';

    public static string $singular = 'career';

    public static bool $timestamps = true;

    public function fields(): array
    {
        return [
            Field::text('id', 40)->key()->rules(['regex:/^[a-z0-9-]+$/'])->label('Id')->help('Lowercase slug used in the URL, e.g. rn. Can\'t be changed later.'),
            Field::text('title', 120)->required(),
            Field::text('soc_code', 7)->required()->unique()->rules(['regex:/^\d{2}-\d{4}$/'])->label('SOC code')->help('BLS occupation code, e.g. 29-1141.'),
            Field::integer('pay_low')->label('Pay, 25th percentile'),
            Field::integer('pay_median')->label('Pay, median'),
            Field::integer('pay_high')->label('Pay, 75th percentile'),
            Field::integer('pay_year', 2000, 2100)->label('Pay survey year'),
            Field::select('pay_area', ['FL' => 'Florida', 'US' => 'United States'])->label('Pay covers')->help('US only where BLS publishes no Florida wage.'),
            Field::boolean('pay_hourly')->label('Estimated from hourly pay')->help('BLS pays this job by the hour; the figures are hourly times 2,080.'),
            Field::belongsTo('outlook_id', 'outlooks', 'label')->label('Outlook'),
            Field::text('outlook_note', 60),
            Field::textarea('description')->required(),
            Field::textarea('day_description')->required()->label('A day in the job'),
        ];
    }

    public function columns(): array
    {
        return ['title', 'id', 'soc_code', 'pay_median', 'outlook_id'];
    }

    public function searchable(): array
    {
        return ['id', 'title', 'soc_code'];
    }

    public function orderBy(): array
    {
        return ['title', 'asc'];
    }

    public function check(array $data, ?object $row): array
    {
        $pay = array_filter([$data['pay_low'] ?? null, $data['pay_median'] ?? null, $data['pay_high'] ?? null], fn ($v) => $v !== null);
        $sorted = $pay;
        sort($sorted);

        if (array_values($pay) !== $sorted) {
            return ['pay_median' => 'Pay should rise from 25th percentile to median to 75th.'];
        }

        return $pay && blank($data['pay_area'] ?? null) ? ['pay_area' => 'Say whether this pay is for Florida or the US.'] : [];
    }

    public function children(): array
    {
        return [[CareerDegree::class, 'career_id']];
    }
}
