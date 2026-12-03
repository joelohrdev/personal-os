<?php

namespace App\Domains\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HouseholdInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(public string $householdName, public string $inviterName, public string $url) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('You are invited to :household', ['household' => $this->householdName]))
            ->line(__(':inviter invited you to share :household.', ['inviter' => $this->inviterName, 'household' => $this->householdName]))
            ->action(__('Accept invitation'), $this->url)
            ->line(__('The link works for :days days. If you were not expecting this, ignore it.', ['days' => 7]));
    }
}
