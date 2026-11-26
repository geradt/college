<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Email;

/**
 * Shared by the reminder emails: every one ends with a link that turns that
 * kind of email off, and carries the List-Unsubscribe headers mail apps use
 * for their own unsubscribe button.
 */
abstract class Reminder extends Notification
{
    /** Key in User::NOTIFICATIONS that this email is switched by. */
    public const KIND = '';

    /** @param  Collection<int, object>  $items */
    public function __construct(public Collection $items) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    abstract protected function compose(User $user, MailMessage $mail): MailMessage;

    abstract protected function why(): string;

    public function toMail(User $notifiable): MailMessage
    {
        $off = self::unsubscribeUrl($notifiable, static::KIND);

        return $this->compose($notifiable, (new MailMessage)->greeting("Hi {$notifiable->first_name},"))
            ->line("You get these because {$this->why()} are on in your settings. [Turn them off]({$off}).")
            ->salutation('Florida Career Paths')
            ->withSymfonyMessage(function (Email $message) use ($off) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', "<{$off}>");
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }

    /** A link that works without signing in. The signature stops anyone guessing another student's. */
    public static function unsubscribeUrl(User $user, string $kind): string
    {
        // signed over the path only, so a proxy or a second domain in front of
        // the site doesn't break the link
        return url(URL::signedRoute('unsubscribe', ['user' => $user->id, 'kind' => $kind], absolute: false));
    }

    /** "today", "tomorrow" or "in 5 days". */
    protected static function inDays(int $days): string
    {
        return match ($days) {
            0 => 'today',
            1 => 'tomorrow',
            default => "in {$days} days",
        };
    }
}
