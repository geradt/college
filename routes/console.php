<?php

use App\Models\User;
use App\Reminders\ReminderSender;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Admins can't be made from the site by someone who isn't one already, so
// the first admin on a fresh server comes from here.
Artisan::command('app:admin {email} {--revoke : Take admin access away instead}', function (string $email) {
    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error("No user has the email {$email}.");

        return 1;
    }
    $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();
    $this->info($user->is_admin ? "{$user->name} is now an admin." : "{$user->name} is no longer an admin.");
})->purpose('Give a user admin access, or take it away with --revoke');

Artisan::command('app:send-reminders', function (ReminderSender $sender) {
    $sent = $sender->run();
    $this->info("Sent {$sent['deadlines']} deadline and {$sent['openHouses']} open house emails.");
})->purpose('Email deadline reminders and open house notices that are due today');

// needs `php artisan schedule:run` every minute from cron on the server
Schedule::command('app:send-reminders')->dailyAt('08:00')->timezone('America/New_York')->withoutOverlapping();
