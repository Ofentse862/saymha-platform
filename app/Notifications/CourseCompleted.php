<?php

namespace App\Notifications;

use App\Models\Enrolment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CourseCompleted extends Notification
{
    public function __construct(public Enrolment $enrolment) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject('Course completed: '.$this->enrolment->course->title)
            ->greeting('Dear '.($notifiable->first_name ?: 'participant').',')
            ->line('You have completed '.$this->enrolment->course->title.'. Your certificate is available in My SAYMHA.')
            ->action('Open My Certificates', url('/my-saymha/certificates'));
    }

    public function toArray($notifiable): array
    {
        return ['headline' => 'You completed '.$this->enrolment->course->title, 'url' => '/my-saymha/certificates'];
    }
}
