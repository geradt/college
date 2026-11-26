<?php

namespace App\Admin\Resources;

use App\Admin\Field;
use App\Admin\Resource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class Users extends Resource
{
    public static string $slug = 'users';

    public static string $table = 'users';

    public static string $label = 'Users';

    public static string $singular = 'user';

    public static string $group = 'People';

    public static bool $timestamps = true;

    public static bool $catalog = false;

    public function fields(): array
    {
        return [
            Field::text('first_name', 100)->required(),
            Field::text('last_name', 100)->required(),
            Field::email('email')->required()->unique(),
            Field::password()->required()->help('At least 8 characters. Leave blank to keep the current one.'),
            Field::boolean('is_admin')->label('Admin')->help('Admins can open this dashboard and change any data.'),
            Field::belongsTo('high_school_id', 'high_schools', 'name', 'id', 'city')->label('High school'),
            Field::integer('grad_year', 2000, 2100)->label('Graduating class'),
            Field::belongsTo('plan_degree_id', 'degrees', 'name', 'id', 'credential_code')->label('Plan degree'),
            Field::boolean('notify_deadlines')->label('Email: deadlines'),
            Field::boolean('notify_open_houses')->label('Email: open houses'),
            Field::boolean('notify_digest')->label('Email: monthly digest'),
            Field::datetime('email_verified_at')->readonly()->label('Email verified'),
            Field::datetime('terms_accepted_at')->readonly()->label('Agreed to terms'),
            Field::datetime('created_at')->readonly()->label('Signed up'),
        ];
    }

    public function columns(): array
    {
        return ['first_name', 'last_name', 'email', 'is_admin', 'created_at'];
    }

    public function searchable(): array
    {
        return ['first_name', 'last_name', 'email'];
    }

    public function orderBy(): array
    {
        return ['created_at', 'desc'];
    }

    public function title(object $row): string
    {
        return trim("{$row->first_name} {$row->last_name}");
    }

    public function check(array $data, ?object $row): array
    {
        return $row && $row->id === auth()->id() && empty($data['is_admin'])
            ? ['is_admin' => 'You can\'t take away your own admin access.']
            : [];
    }

    public function prepare(array $data, ?object $row, Request $request): array
    {
        if (filled($data['password'] ?? null)) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        return $data;
    }

    public function deleting(object $row, Request $request): void
    {
        if ($row->id === $request->user()->id) {
            throw ValidationException::withMessages(['delete' => 'You can\'t delete your own account from here.']);
        }
    }

    public function children(): array
    {
        return [[SavedColleges::class, 'user_id'], [SavedDegrees::class, 'user_id'], [PlanTasks::class, 'user_id']];
    }
}
