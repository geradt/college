<?php

namespace App\Http\Controllers;

use App\Models\UserPlanTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Plan', [
            'why' => request()->user()->planDegree?->why,
        ]);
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
     * switching plans and back restores it. Student-wide tasks (Bright
     * Futures, applying) count under every plan, so unticking one clears it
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
