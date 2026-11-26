<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Strengths extends Resource
{
    public static string $slug = 'strengths';

    public static string $table = 'college_strengths';

    public static string $label = 'Strength scores';

    public static string $singular = 'strength score';

    public static string $group = 'College details';

    public static array $key = ['college_id', 'metric_id'];

    public function fields(): array
    {
        return [
            Field::belongsTo('college_id', 'colleges')->key()->label('College'),
            Field::belongsTo('metric_id', 'strength_metrics', 'label')->key()->label('Metric'),
            Field::select('score', ['1' => '1 Fair', '2' => '2 Solid', '3' => '3 Strong', '4' => '4 Standout'])->required(),
        ];
    }

    public function searchable(): array
    {
        return ['college_id', 'metric_id'];
    }

    public function orderBy(): array
    {
        return ['college_id', 'asc'];
    }
}
