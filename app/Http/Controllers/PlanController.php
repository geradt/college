<?php

namespace App\Http\Controllers;

use App\Models\UserPlanTask;
use App\Reminders\ReminderSender;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function show(): Response
    {
        $user = request()->user();
        $today = CarbonImmutable::now(config('florida.timezone'))->toDateString();

        return Inertia::render('Plan', [
            'why' => $user->planDegree?->why,
            'testDates' => self::testDates($today),
            'deadlines' => self::nextDeadlines($user->grad_year, $today),
        ]);
    }

    /**
     * SAT, ACT and CLT dates a student can still sign up for: the test is
     * ahead and registration hasn't closed, or its deadline isn't out yet.
     *
     * @return list<array<string, mixed>>
     */
    public static function testDates(string $today): array
    {
        return DB::table('test_dates')
            ->where('test_on', '>=', $today)
            ->where(fn ($q) => $q->whereRaw('coalesce(late_register_by, register_by) >= ?', [$today])
                ->orWhereNull('register_by'))
            ->orderBy('test_on')->orderBy('test')
            ->get()
            ->map(fn ($t) => [
                'test' => $t->test,
                'testOn' => $t->test_on,
                'registerBy' => $t->register_by,
                'lateRegisterBy' => $t->late_register_by,
                'scoresBy' => $t->scores_by,
                'note' => $t->note,
                'sourceUrl' => $t->source_url,
            ])->all();
    }

    /**
     * Each college's next application deadline for the student's class, so
     * the plan can tell which test dates get scores there in time. Every
     * college, not just saved ones: with nothing saved the plan falls back
     * to the campuses that offer the degree.
     *
     * @return array<string, array{dueOn: string, kind: string, label: ?string}>
     */
    public static function nextDeadlines(?int $gradYear, string $today): array
    {
        return DB::table('college_deadlines')
            ->where('due_on', '>=', $today)
            ->orderBy('due_on')
            ->get(['college_id', 'entry_term', 'entry_year', 'kind', 'label', 'due_on'])
            ->filter(fn ($d) => ReminderSender::forClassOf($gradYear, $d->entry_term, (int) $d->entry_year))
            ->unique('college_id')
            ->mapWithKeys(fn ($d) => [$d->college_id => ['dueOn' => $d->due_on, 'kind' => $d->kind, 'label' => $d->label]])
            ->all();
    }

    /**
     * Set or clear the one degree the plan is built around.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'degree' => ['nullable', 'string', Rule::exists('degrees', 'id')],
        ]);

        $request->user()->update(['plan_degree_id' => $data['degree'] ?? null]);

        return back();
    }

    /**
     * Tick or untick a task. A tick is recorded against the current plan, so
     * switching plans and back restores it. Student-wide tasks (a test
     * score, applying) count under every plan, so unticking one clears it
     * everywhere.
     */
    public function toggleTask(Request $request, string $task): RedirectResponse
    {
        abort_unless(in_array($task, UserPlanTask::TASKS, true), 404);

        $user = $request->user();
        abort_unless($user->plan_degree_id, 409);

        if (in_array($task, $user->planTasksDone(), true)) {
            $user->planTasks()->where('task', $task)
                ->when(! in_array($task, UserPlanTask::STUDENT_WIDE, true), fn ($q) => $q->where('degree_id', $user->plan_degree_id))
                ->delete();
        } else {
            $user->planTasks()->create(['degree_id' => $user->plan_degree_id, 'task' => $task, 'completed_at' => now()]);
        }

        return back();
    }
}
