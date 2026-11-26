<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Registry;
use App\Http\Controllers\Controller;
use App\Models\UserPlanTask;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** The admin home: who is signing up, what they save, and where the data has holes. */
class DashboardController extends Controller
{
    private const WEEKS = 12;

    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'nav' => Registry::nav(),
            'users' => $this->users(),
            'signups' => $this->signups(),
            'popular' => [
                'colleges' => $this->top('saved_colleges', 'college_id', 'colleges', 'name'),
                'degrees' => $this->top('saved_degrees', 'degree_id', 'degrees', 'name'),
                'plans' => $this->top('users', 'plan_degree_id', 'degrees', 'name'),
            ],
            'tasks' => $this->tasks(),
            'gradYears' => DB::table('users')->whereNotNull('grad_year')
                ->groupBy('grad_year')->orderBy('grad_year')
                ->selectRaw('grad_year as label, count(*) as count')->get(),
            'tables' => collect(Registry::RESOURCES)->map(fn ($class) => [
                'slug' => $class::$slug,
                'label' => $class::$label,
                'group' => $class::$group,
                'count' => DB::table($class::$table)->count(),
            ]),
            'sectors' => DB::table('colleges')->join('sectors', 'sectors.id', '=', 'colleges.sector_id')
                ->groupBy('sectors.id', 'sectors.label', 'sectors.position')->orderBy('sectors.position')
                ->selectRaw('sectors.id, sectors.label, count(*) as count')->get(),
            'sectorColours' => config('florida.sector_colours'),
            'gaps' => $this->gaps(),
        ]);
    }

    /** @return array<string, int> */
    private function users(): array
    {
        $users = DB::table('users');
        $now = CarbonImmutable::now();

        return [
            'total' => (clone $users)->count(),
            'admins' => (clone $users)->where('is_admin', true)->count(),
            'week' => (clone $users)->where('created_at', '>=', $now->subDays(7))->count(),
            'month' => (clone $users)->where('created_at', '>=', $now->subDays(30))->count(),
            'withSchool' => (clone $users)->whereNotNull('high_school_id')->count(),
            'withPlan' => (clone $users)->whereNotNull('plan_degree_id')->count(),
            'savedAny' => DB::table('users')->where(fn ($q) => $q
                ->whereExists(fn ($e) => $e->from('saved_colleges')->whereColumn('saved_colleges.user_id', 'users.id'))
                ->orWhereExists(fn ($e) => $e->from('saved_degrees')->whereColumn('saved_degrees.user_id', 'users.id')))
                ->count(),
            'digest' => (clone $users)->where('notify_digest', true)->count(),
            'deadlines' => (clone $users)->where('notify_deadlines', true)->count(),
            'openHouses' => (clone $users)->where('notify_open_houses', true)->count(),
        ];
    }

    /**
     * New accounts per week, oldest first, ending with the current week.
     *
     * @return list<array{week: string, count: int}>
     */
    private function signups(): array
    {
        $start = CarbonImmutable::now()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $weeks = [];
        for ($i = 0; $i < self::WEEKS; $i++) {
            $weeks[$start->addWeeks($i)->toDateString()] = 0;
        }
        DB::table('users')->where('created_at', '>=', $start)->pluck('created_at')
            ->each(function ($at) use (&$weeks) {
                $weeks[CarbonImmutable::parse($at)->startOfWeek()->toDateString()]++;
            });

        return collect($weeks)->map(fn ($count, $week) => ['week' => $week, 'count' => $count])->values()->all();
    }

    /** @return list<object{id: string, label: string, count: int}> */
    private function top(string $table, string $column, string $target, string $label, int $limit = 8)
    {
        return DB::table($table)->whereNotNull("{$table}.{$column}")
            ->join($target, "{$target}.id", '=', "{$table}.{$column}")
            ->groupBy("{$target}.id", "{$target}.{$label}")
            ->orderByDesc('count')->orderBy("{$target}.{$label}")->limit($limit)
            ->selectRaw("{$target}.id, {$target}.{$label} as label, count(*) as count")->get();
    }

    /** @return list<array{task: string, count: int}> */
    private function tasks(): array
    {
        $counts = DB::table('user_plan_tasks')->groupBy('task')->selectRaw('task, count(distinct user_id) as count')->pluck('count', 'task');

        return array_map(fn ($t) => ['task' => $t, 'count' => (int) ($counts[$t] ?? 0)], UserPlanTask::TASKS);
    }

    /**
     * Facts the site shows as Unknown, counted, so it's clear what to fill in next.
     *
     * @return list<array{label: string, count: int, of: int, slug: string}>
     */
    private function gaps(): array
    {
        $colleges = DB::table('colleges')->count();
        $programs = DB::table('college_programs')->count();
        $careers = DB::table('careers')->count();
        $degrees = DB::table('degrees')->count();
        $campuses = DB::table('college_campuses')->count();

        return [
            ['label' => 'Colleges with no photo', 'slug' => 'media', 'of' => $colleges,
                'count' => DB::table('colleges')->whereNotExists(fn ($q) => $q->from('college_media')->whereColumn('college_media.college_id', 'colleges.id'))->count()],
            ['label' => 'Colleges with no tuition', 'slug' => 'colleges', 'of' => $colleges,
                'count' => DB::table('colleges')->whereNull('tuition_in_state')->count()],
            ['label' => 'Colleges with no enrollment', 'slug' => 'colleges', 'of' => $colleges,
                'count' => DB::table('colleges')->whereNull('enrollment')->count()],
            ['label' => 'Selective colleges with no admit rate', 'slug' => 'colleges', 'of' => $colleges,
                'count' => DB::table('colleges')->where('open_admission', false)->whereNull('admit_rate')->count()],
            ['label' => 'Colleges with no deadlines and not rolling', 'slug' => 'deadlines', 'of' => $colleges,
                'count' => DB::table('colleges')->where('rolling_admission', false)
                    ->whereNotExists(fn ($q) => $q->from('college_deadlines')->whereColumn('college_deadlines.college_id', 'colleges.id'))->count()],
            ['label' => 'Programs with no description', 'slug' => 'programs', 'of' => $programs,
                'count' => DB::table('college_programs')->whereNull('description')->count()],
            ['label' => 'Programs that don\'t say if online', 'slug' => 'programs', 'of' => $programs,
                'count' => DB::table('college_programs')->whereNull('online')->count()],
            ['label' => 'Careers with no Florida pay', 'slug' => 'careers', 'of' => $careers,
                'count' => DB::table('careers')->whereNull('pay_median')->count()],
            ['label' => 'Careers with no outlook', 'slug' => 'careers', 'of' => $careers,
                'count' => DB::table('careers')->whereNull('outlook_id')->count()],
            ['label' => 'Degrees no college offers', 'slug' => 'degrees', 'of' => $degrees,
                'count' => DB::table('degrees')->whereNotExists(fn ($q) => $q->from('college_programs')->whereColumn('college_programs.degree_id', 'degrees.id'))->count()],
            ['label' => 'Degrees with no careers', 'slug' => 'career-degree', 'of' => $degrees,
                'count' => DB::table('degrees')->whereNotExists(fn ($q) => $q->from('career_degree')->whereColumn('career_degree.degree_id', 'degrees.id'))->count()],
            ['label' => 'Campuses with no map point', 'slug' => 'campuses', 'of' => $campuses,
                'count' => DB::table('college_campuses')->whereNull('lat')->count()],
        ];
    }
}
