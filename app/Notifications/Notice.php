<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A plain transactional message: a heading, an optional sentence of detail and a link into My SAYMHA. */
class Notice extends Notification
{
    public function __construct(public string $headline, public ?string $detail = null, public string $url = '/my-saymha', public string $action = 'Open My SAYMHA') {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $m = (new MailMessage)->subject($this->headline)->greeting('Dear '.($notifiable->first_name ?: 'member').',')->line($this->headline.'.');
        if ($this->detail) {
            $m->line($this->detail);
        }

        return $m->action($this->action, url($this->url));
    }

    public function toArray($notifiable): array
    {
        return ['headline' => $this->headline, 'url' => $this->url];
    }
}
