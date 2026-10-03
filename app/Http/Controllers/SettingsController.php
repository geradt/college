<?php

namespace App\Http\Controllers;

use App\Models\HighSchool;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Settings', [
            'highSchools' => HighSchool::orderBy('name')->get(['id', 'name', 'city']),
            'gradYears' => AuthController::gradYears(),
        ]);
    }

    /**
     * Settings save field by field as the student edits, so every key is
     * optional and only what was sent is changed.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'high_school_id' => ['sometimes', 'nullable', Rule::exists('high_schools', 'id')],
            'home_override' => ['sometimes', 'nullable', 'string', Rule::exists('high_schools', 'city')],
            'grad_year' => ['sometimes', 'nullable', Rule::in(AuthController::gradYears())],
            'notify' => ['sometimes', 'array'],
            'notify.*' => ['boolean'],
        ]);

        if (isset($data['notify'])) {
            $data['notify'] = array_merge(
                $user->notify ?? [],
                array_intersect_key($data['notify'], array_flip(User::NOTIFICATIONS)),
            );
        }

        $user->update($data);

        return back();
    }
}
