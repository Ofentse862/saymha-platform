<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationUpdate extends Notification
{
    public function __construct(public Application $application, public string $headline, public ?string $note = null) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $m = (new MailMessage)->subject($this->headline.' ('.$this->application->reference.')')
            ->greeting('Dear '.($notifiable->first_name ?: 'applicant').',')
            ->line($this->headline.'.');
        if ($this->note) {
            $m->line($this->note);
        }

        return $m->action('Open My SAYMHA', url('/my-saymha/applications/'.$this->application->id));
    }

    public function toArray($notifiable): array
    {
        return ['application_id' => $this->application->id, 'headline' => $this->headline];
    }
}
