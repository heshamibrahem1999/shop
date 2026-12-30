<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class VendorTeamInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $vendorName,
        private readonly string $roleLabel,
        private readonly string $actionUrl,
        private readonly bool $needsAccount,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("You have been invited to join {$this->vendorName} on Shop")
            ->line("You have been invited to join the {$this->vendorName} store team as {$this->roleLabel}.");

        if ($this->needsAccount) {
            $message->line('Create your account with this email address and you will join the team right away. The invitation link expires in 14 days.')
                ->action('Create account and join', $this->actionUrl);
        } else {
            $message->line('Your access is already active. Sign in to open the store workspace.')
                ->action('Open store workspace', $this->actionUrl);
        }

        return $message;
    }
}
