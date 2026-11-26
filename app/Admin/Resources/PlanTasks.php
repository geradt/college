<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;

class PlanTasks extends Resource
{
    public static string $slug = 'plan-tasks';

    public static string $table = 'user_plan_tasks';

    public static string $label = 'Plan tasks';

    public static string $singular = 'plan task';

    public static string $group = 'People';

    public static array $key = ['user_id', 'degree_id', 'task'];

    public static bool $catalog = false;

    public function fields(): array
    {
        return [
            Field::belongsTo('user_id', 'users', 'email')->key()->label('User'),
            Field::belongsTo('degree_id', 'degrees')->key()->label('Degree'),
            Field::select('task', ['bright' => 'Check Bright Futures', 'visit' => 'Visit a campus', 'courses' => 'Line up courses', 'talk' => 'Talk to someone in the job', 'apply' => 'Note application deadlines'])->key(),
            Field::datetime('completed_at')->required()->label('Ticked'),
        ];
    }

    public function searchable(): array
    {
        return ['degree_id', 'task'];
    }

    public function orderBy(): array
    {
        return ['completed_at', 'desc'];
    }
}
