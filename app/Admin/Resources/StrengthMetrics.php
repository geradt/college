<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class StrengthMetrics extends Resource
{
    public static string $slug = 'strength-metrics';

    public static string $table = 'strength_metrics';

    public static string $label = 'Strength metrics';

    public static string $singular = 'strength metric';

    public static string $group = 'Lookups';

    public function fields(): array
    {
        return [
            Field::text('id', 20)->key()->rules(['regex:/^[a-z0-9-]+$/'])->label('Id'),
            Field::text('label', 40)->required(),
            Field::text('note', 255)->required(),
            Field::integer('position', 0, 255)->required(),
        ];
    }

    public function children(): array
    {
        return [[Strengths::class, 'metric_id']];
    }
}
