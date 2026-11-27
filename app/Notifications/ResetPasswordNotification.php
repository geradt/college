<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** The reset email, in the site's own words instead of Laravel's. */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false));
        $minutes = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Reset your '.config('app.name').' password')
            ->greeting("Hi {$notifiable->first_name},")
            ->line('Someone asked to reset the password for your '.config('app.name').' account. If it was you, use the button below.')
            ->action('Choose a new password', $url)
            ->line("The link works once and expires in {$minutes} minutes.")
            ->line('If you didn\'t ask for this, ignore this email. Your password stays the same.')
            ->salutation(config('app.name'));
    }
}
