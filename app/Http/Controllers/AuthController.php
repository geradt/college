<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function showRegister(Request $request): Response
    {
        return Inertia::render('Auth/Register', [
            'pending' => $request->session()->get('pending_save.type'),
            'gradYears' => self::gradYears(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Enter the email you signed up with.',
            'email.email' => 'That does not look like an email address.',
            'password.required' => 'Enter your password.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['password' => 'That email and password do not match an account.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return $this->landing($request);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'grad_year' => ['nullable', Rule::in(self::gradYears())],
        ], [
            'name.required' => 'What should we call you?',
            'email.required' => 'We need an email to save your work.',
            'email.email' => 'That does not look like an email address.',
            'email.unique' => 'There is already an account with that email. Log in instead.',
            'password.min' => 'Use at least 8 characters.',
            'password.required' => 'Use at least 8 characters.',
        ]);

        $user = User::create([
            ...$data,
            'notify' => ['deadlines' => true, 'openhouse' => true, 'digest' => false],
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return $this->landing($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Keep whatever they pressed Save on before signing in, and land them on
     * that list rather than a cold homepage.
     */
    private function landing(Request $request): RedirectResponse
    {
        $pending = $request->session()->pull('pending_save');
        $user = $request->user();

        if ($pending && $pending['type'] === 'campus') {
            $user->savedColleges()->syncWithoutDetaching([$pending['id']]);

            return redirect()->route('saved.colleges');
        }
        if ($pending && $pending['type'] === 'degree') {
            $user->savedDegrees()->syncWithoutDetaching([$pending['id']]);

            return redirect()->route('saved.degrees');
        }

        return redirect()->intended('/');
    }

    /**
     * A rolling window: the audience spans middle-schoolers to adult returners.
     *
     * @return list<string>
     */
    public static function gradYears(): array
    {
        $now = (int) date('Y');

        return array_map('strval', range($now - 4, $now + 8));
    }
}
