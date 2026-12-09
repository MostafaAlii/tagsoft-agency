<?php
declare(strict_types=1);
namespace Authentication\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
final class PasswordResetNotification extends Notification implements ShouldQueue {
    use Queueable;
    public function __construct(
        private readonly string $token,
        private readonly string $guard,
        private readonly string $email,
    ) {}

    public function via(mixed $notifiable): array {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage {
        $url = rtrim((string) config('app.frontend_url'), '/')
            . '/' . $this->guard . '/reset-password'
            . '?token=' . urlencode($this->token)
            . '&email=' . urlencode($this->email);
        $expire = (int) config("auth.passwords.{$this->guard}.expire", 60);
        return (new MailMessage)
            ->subject('Password Reset Request')
            ->line('You are receiving this email because we received a password reset request for your account.')
            ->action('Reset Password', $url)
            ->line("This link expires in {$expire} minutes.")
            ->line('If you did not request a password reset, no further action is required.');
    }
}