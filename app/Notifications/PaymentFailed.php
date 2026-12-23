<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentFailed extends Notification
{
    public function __construct(public Payment $payment) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    private function url(): string
    {
        if ($this->payment->purpose === 'essay') return '/apply/essay';
        return $this->payment->purpose === 'membership' ? '/my-saymha/membership' : '/my-saymha/learning';
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject('Your payment was not completed')
            ->greeting('Dear '.($notifiable->first_name ?: 'member').',')
            ->line('Paystack reported that your payment of R'.number_format($this->payment->amount_cents / 100, 2, '.', ',').' was not completed. Nothing has been charged to you for this attempt.')
            ->line('You may try again at any time from My SAYMHA.')
            ->action('Try again', url($this->url()));
    }

    public function toArray($notifiable): array
    {
        return ['headline' => 'A payment was not completed. You may try again.', 'url' => $this->url()];
    }
}
