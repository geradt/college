<?php

namespace App\Notifications;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;

/** Open houses and visit days in the next week at the student's saved colleges. */
class OpenHouseReminder extends Reminder
{
    public const KIND = 'openhouse';

    protected function why(): string
    {
        return 'open house emails';
    }

    protected function compose(User $user, MailMessage $mail): MailMessage
    {
        $first = $this->items->first();
        $mail->subject($this->items->count() === 1
            ? "Open house at {$first->college_name}"
            : "{$this->items->count()} campus visits coming up");

        $mail->line($this->items->count() === 1
            ? 'A campus you saved is opening its doors to visitors this week:'
            : 'Campuses you saved are opening their doors to visitors this week:');

        foreach ($this->items as $e) {
            $start = CarbonImmutable::parse($e->starts_at);
            $when = $start->format('l, F j \a\t g:i a');
            $title = $e->url ? "[{$e->title}]({$e->url})" : $e->title;
            $mail->line("**{$e->college_name}** · {$title}: {$when}.");
        }

        return $mail
            ->action('See your saved campuses', url('/saved/colleges'))
            ->line('Most visits ask you to sign up first, so check the college\'s page.');
    }
}
