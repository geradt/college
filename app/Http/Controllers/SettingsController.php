<?php

namespace App\Http\Controllers;

use App\Models\HighSchool;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'high_school_id' => ['sometimes', 'nullable', Rule::exists('high_schools', 'id')],
            'grad_year' => ['sometimes', 'nullable', Rule::in(AuthController::gradYears())],
            'notify' => ['sometimes', 'array'],
            'notify.*' => ['boolean'],
        ]);

        // the page sends {deadlines: true}; each key has its own column
        foreach ($data['notify'] ?? [] as $key => $on) {
            if (isset(User::NOTIFICATIONS[$key])) {
                $data[User::NOTIFICATIONS[$key]] = (bool) $on;
            }
        }
        unset($data['notify']);

        $user->update($data);

        return back();
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Enter your current password.',
            'current_password.current_password' => 'That is not your current password.',
            'password.required' => 'Use at least 8 characters.',
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The two new passwords do not match.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password changed.');
    }

    /**
     * Deletes the account and everything hanging off it: saved lists and
     * plan progress go with it through the foreign keys.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['delete_password' => ['required', 'current_password']], [
            'delete_password.required' => 'Enter your password to delete your account.',
            'delete_password.current_password' => 'That is not your password.',
        ]);

        $user = $request->user();
        if ($user->is_admin && User::where('is_admin', true)->count() === 1) {
            return back()->withErrors(['delete_password' => 'You are the only admin. Make someone else an admin first.']);
        }

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Your account and everything saved with it are deleted.');
    }
}
