<?php

namespace App\Notifications;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;

/** Application deadlines coming up at the student's saved colleges. */
class DeadlineReminder extends Reminder
{
    public const KIND = 'deadlines';

    private const KINDS = ['early_decision' => 'Early decision', 'early_action' => 'Early action', 'priority' => 'Priority', 'regular' => 'Regular', 'final' => 'Final'];

    protected function why(): string
    {
        return 'deadline reminders';
    }

    protected function compose(User $user, MailMessage $mail): MailMessage
    {
        $first = $this->items->first();
        $mail->subject($this->items->count() === 1
            ? "{$first->college_name}: application due ".self::inDays($first->days_left)
            : "{$this->items->count()} application deadlines coming up");

        $mail->line($this->items->count() === 1
            ? 'An application deadline at a campus you saved is coming up:'
            : 'Application deadlines at campuses you saved are coming up:');

        foreach ($this->items as $d) {
            $what = ucfirst($d->entry_term)." {$d->entry_year}, ".($d->label ?: self::KINDS[$d->kind] ?? $d->kind);
            $date = CarbonImmutable::parse($d->due_on)->format('l, F j');
            $college = '['.$d->college_name.']('.url("/colleges/{$d->college_id}").')';
            $mail->line("**{$college}** · {$what}: due {$date}, ".self::inDays($d->days_left).'.');
        }

        return $mail
            ->action('See your saved campuses', url('/saved/colleges'))
            ->line('We take these dates from each college\'s website. Check with the college before you apply.');
    }
}
