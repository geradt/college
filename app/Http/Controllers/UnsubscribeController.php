<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The "Turn them off" link in reminder emails. Opening the link only asks;
 * mail scanners open links too, so turning off takes a POST. Mail apps'
 * own unsubscribe button POSTs straight to the same signed URL.
 */
class UnsubscribeController extends Controller
{
    public const KINDS = ['deadlines' => 'deadline reminders', 'openhouse' => 'open house emails'];

    public function show(User $user, string $kind): Response
    {
        abort_unless(isset(self::KINDS[$kind]), 404);

        return Inertia::render('Unsubscribe', [
            'what' => self::KINDS[$kind],
            'on' => (bool) $user->{User::NOTIFICATIONS[$kind]},
            'action' => request()->fullUrl(),
        ]);
    }

    public function store(Request $request, User $user, string $kind): Response|\Illuminate\Http\Response
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        $user->forceFill([User::NOTIFICATIONS[$kind] => false])->save();

        // a mail app's one-click button wants a plain 200, not a page
        if (! $request->header('X-Inertia')) {
            return response('Unsubscribed.');
        }

        return Inertia::render('Unsubscribe', ['what' => self::KINDS[$kind], 'on' => false, 'action' => null]);
    }
}
