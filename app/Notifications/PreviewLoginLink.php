<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails a one-time sign-in link for a preview environment.
 */
class PreviewLoginLink extends Notification
{
    public function __construct(public string $url, public int $expiresInMinutes) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Sign in to '.config('app.name').' (preview)')
            ->line('Use this link to sign in to the preview at '.parse_url(config('app.url'), PHP_URL_HOST).'.')
            ->action('Sign in', $this->url)
            ->line("It works once and expires in {$this->expiresInMinutes} minutes.")
            ->line('If you didn’t ask for it, you can ignore this email.');
    }
}
