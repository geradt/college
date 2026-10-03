<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public const TASKS = ['bright', 'visit', 'courses', 'talk', 'apply'];

    public function show(): Response
    {
        return Inertia::render('Plan');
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

    public function toggleTask(Request $request, string $task): RedirectResponse
    {
        abort_unless(in_array($task, self::TASKS, true), 404);

        $user = $request->user();
        $done = $user->plan_done ?? [];
        $done[$task] = ! ($done[$task] ?? false);
        $user->update(['plan_done' => $done]);

        return back();
    }
}
