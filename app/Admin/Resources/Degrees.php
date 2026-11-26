<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class Degrees extends Resource
{
    public static string $slug = 'degrees';

    public static string $table = 'degrees';

    public static string $label = 'Degrees';

    public static string $singular = 'degree';

    public static bool $timestamps = true;

    public function fields(): array
    {
        return [
            Field::text('id', 40)->key()->rules(['regex:/^[a-z0-9-]+$/'])->label('Id')->help('Lowercase slug used in the URL, e.g. nursing-bsn. Can\'t be changed later.'),
            Field::text('name', 120)->required(),
            Field::belongsTo('credential_code', 'credentials', 'name', 'code')->required()->label('Credential'),
            Field::belongsTo('field_id', 'fields')->required()->label('Field'),
            Field::text('duration_label', 40)->help('e.g. 4 years'),
            Field::integer('duration_min_months', 0, 240)->label('Shortest, in months'),
            Field::integer('duration_max_months', 0, 240)->label('Longest, in months'),
            Field::textarea('why')->required(),
        ];
    }

    public function columns(): array
    {
        return ['name', 'id', 'credential_code', 'field_id', 'duration_label'];
    }

    public function searchable(): array
    {
        return ['id', 'name'];
    }

    public function orderBy(): array
    {
        return ['name', 'asc'];
    }

    public function check(array $data, ?object $row): array
    {
        $min = $data['duration_min_months'] ?? null;
        $max = $data['duration_max_months'] ?? null;

        return $min !== null && $max !== null && $min > $max
            ? ['duration_max_months' => 'Longest can\'t be shorter than shortest.']
            : [];
    }

    public function children(): array
    {
        return [
            [Programs::class, 'degree_id'],
            [CareerDegree::class, 'degree_id'],
            [Pathways::class, 'from_degree_id'],
            [Pathways::class, 'to_degree_id'],
            [Stories::class, 'degree_id'],
        ];
    }
}
