<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\ReadsSourceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Sign-in accounts for trying the site, from demo-users.json, including the
 * admin. A new account's password is "password"; a reseed leaves an existing
 * account's password alone, so one changed in Settings survives. Run by
 * DatabaseSeeder only outside production.
 */
class DemoUserSeeder extends Seeder
{
    use ReadsSourceData;

    public function run(): void
    {
        foreach ($this->source('demo-users.json', 'users') as $s) {
            $schoolId = null;
            if ($school = $s['high_school']) {
                $schoolId = DB::table('high_schools')
                    ->where('district_number', $school['district_number'])
                    ->where('school_number', $school['school_number'])
                    ->value('id') ?? throw new RuntimeException("demo-users.json: no school {$school['district_number']}/{$school['school_number']}");
            }

            $user = User::firstOrNew(['email' => $s['email']]);
            $user->fill([
                'first_name' => $s['first_name'],
                'last_name' => $s['last_name'],
                'high_school_id' => $schoolId,
                'grad_year' => $s['grad_year'],
                'plan_degree_id' => $s['plan_degree_id'],
                'notify_deadlines' => $s['notify']['deadlines'],
                'notify_open_houses' => $s['notify']['open_houses'],
                'notify_digest' => $s['notify']['digest'],
            ]);
            $user->forceFill([
                'is_admin' => $s['is_admin'],
                'password' => $user->exists ? $user->password : Hash::make('password'),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            // Saved lists are shown in the order they were saved, so space the
            // timestamps a second apart to keep the file's order.
            $start = CarbonImmutable::now()->subMinutes(10);
            $user->savedColleges()->sync(collect($s['saved_colleges'])
                ->mapWithKeys(fn ($id, $i) => [$id => ['created_at' => $start->addSeconds($i), 'updated_at' => $start->addSeconds($i)]]));
            $user->savedDegrees()->sync(collect($s['saved_degrees'])
                ->mapWithKeys(fn ($id, $i) => [$id => ['created_at' => $start->addSeconds($i), 'updated_at' => $start->addSeconds($i)]]));

            $user->planTasks()->delete();
            foreach ($s['plan_tasks'] as $t) {
                $user->planTasks()->create([
                    'degree_id' => $t['degree_id'],
                    'task' => $t['task'],
                    'completed_at' => CarbonImmutable::parse($t['completed_on']),
                ]);
            }
        }
    }
}
