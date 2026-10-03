<?php

namespace App\Http\Controllers;

use App\Models\College;
use App\Models\Degree;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SavedController extends Controller
{
    public function colleges(): Response
    {
        return Inertia::render('Saved/Colleges');
    }

    public function degrees(): Response
    {
        return Inertia::render('Saved/Degrees');
    }

    public function toggleCollege(Request $request, College $college): RedirectResponse
    {
        if (! $request->user()) {
            return $this->parkAndRegister($request, 'campus', $college->id);
        }

        $request->user()->savedColleges()->toggle([$college->id]);

        return back();
    }

    public function toggleDegree(Request $request, Degree $degree): RedirectResponse
    {
        if (! $request->user()) {
            return $this->parkAndRegister($request, 'degree', $degree->id);
        }

        $request->user()->savedDegrees()->toggle([$degree->id]);

        return back();
    }

    /**
     * Signed out: remember the pick so it lands in their list once they have
     * an account.
     */
    private function parkAndRegister(Request $request, string $type, string $id): RedirectResponse
    {
        $request->session()->put('pending_save', ['type' => $type, 'id' => $id]);

        return redirect()->route('register');
    }
}
