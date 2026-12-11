<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentRefunded extends Notification
{
    public function __construct(public Payment $payment, public int $cents) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject('A refund has been recorded ('.$this->payment->provider_reference.')')
            ->greeting('Dear '.($notifiable->first_name ?: 'member').',')
            ->line('A refund of R'.number_format($this->cents / 100, 2, '.', ',').' has been issued against payment '.$this->payment->provider_reference.'.')
            ->line('Refunds reach your account according to your bank\'s processing times.')
            ->action('View your payments', url('/my-saymha/payments'));
    }

    public function toArray($notifiable): array
    {
        return ['headline' => 'A refund of R'.number_format($this->cents / 100, 2, '.', ',').' was issued.', 'url' => '/my-saymha/payments'];
    }
}
