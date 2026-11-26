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

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        // the demo accounts exist everywhere but production
        return Inertia::render('Auth/Login', ['demo' => ! app()->isProduction()]);
    }

    public function showRegister(Request $request): Response
    {
        return Inertia::render('Auth/Register', [
            'pending' => $request->session()->get('pending_save.type'),
            'gradYears' => self::gradYears(),
            'highSchools' => HighSchool::orderBy('name')->get(['id', 'name', 'city']),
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
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            // the school sets their hometown, which every distance is measured from
            'high_school_id' => ['required', 'integer', Rule::exists('high_schools', 'id')],
            'grad_year' => ['nullable', Rule::in(self::gradYears())],
            // accounts are 13 and up, which keeps COPPA's parental consent rules out of it
            'agree' => ['accepted'],
        ], [
            'first_name.required' => 'What is your first name?',
            'last_name.required' => 'And your last name?',
            'email.required' => 'We need an email to save your work.',
            'email.email' => 'That does not look like an email address.',
            'email.unique' => 'There is already an account with that email. Log in instead.',
            'password.min' => 'Use at least 8 characters.',
            'password.required' => 'Use at least 8 characters.',
            'high_school_id.required' => 'Pick your high school. We use it to measure how far each campus is from home.',
            'high_school_id.integer' => 'Pick your high school from the list.',
            'high_school_id.exists' => 'Pick your high school from the list.',
            'agree.accepted' => 'Tick the box to confirm you are 13 or older and agree to the Terms and Privacy Policy.',
        ]);
        unset($data['agree']);

        // email preferences start at the column defaults
        $user = User::create($data);
        $user->forceFill(['terms_accepted_at' => now()])->save();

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
