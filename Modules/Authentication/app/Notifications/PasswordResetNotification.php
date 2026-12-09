<?php

declare(strict_types=1);

namespace Authentication\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PasswordResetNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $token,
        private readonly string $guard,
        private readonly string $email,
        private readonly string $name,
        private readonly ?string $company,
        string $mailLocale,
        private readonly string $theme,
    ) {
        // The parent Notification already declares public $locale,
        // and Laravel switches the app locale to it before rendering.
        $this->locale = $mailLocale;
    }

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $url = rtrim((string) config('app.frontend_url'), '/')
            .'/auth/'.$this->guard.'/reset-password'
            .'?token='.urlencode($this->token)
            .'&email='.urlencode($this->email);

        return (new MailMessage())
            ->subject(__('authentication::dashboard/auth.password_reset.subject', [], $this->locale))
            ->view('authentication::emails.password-reset', [
                'appName' => (string) config('app.name'),
                'name'    => $this->name,
                'company' => $this->company,
                'url'     => $url,
                'expire'  => (int) config("auth.passwords.{$this->guard}.expire", 60),
                'locale'  => $this->locale,
                'theme'   => $this->theme,
            ]);
    }
}