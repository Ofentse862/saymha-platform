<?php

namespace App\Notifications;

use App\Models\Relationship;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MembershipReminder extends Notification
{
    public function __construct(public Relationship $rel, public string $headline) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->headline)
            ->greeting('Dear '.($notifiable->first_name ?: 'member').',')
            ->line($this->headline.'.')
            ->line('Membership runs for one year. Renewal before the end date keeps voting rights and member provisions in effect.')
            ->action('Renew my membership', url('/my-saymha/membership'));
    }

    public function toArray($notifiable): array
    {
        return ['headline' => $this->headline, 'url' => '/my-saymha/membership'];
    }
}
