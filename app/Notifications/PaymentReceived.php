<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceived extends Notification
{
    public function __construct(public Payment $payment) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    private function what(): string
    {
        return match ($this->payment->purpose) {
            'membership' => 'SAYMHA annual membership',
            'course' => 'SAYMHA certificate course',
            'essay' => 'SAYMHA Youth Mental Health Essay Competition entry',
            default => 'SAYMHA contribution',
        };
    }

    public function toMail($notifiable): MailMessage
    {
        $p = $this->payment;

        return (new MailMessage)->subject('Receipt for your payment ('.$p->provider_reference.')')
            ->greeting('Dear '.($notifiable->first_name ?: 'member').',')
            ->line('We confirm receipt of R'.number_format($p->amount_cents / 100, 2, '.', ',').' for '.$this->what().'.')
            ->line('Reference: '.$p->provider_reference)
            ->action('View your receipt', url('/my-saymha/payments/'.$p->id.'/receipt'))
            ->line('This message serves as the receipt.');
    }

    public function toArray($notifiable): array
    {
        return ['headline' => 'Payment received for '.$this->what(), 'payment_id' => $this->payment->id, 'url' => '/my-saymha/payments/'.$this->payment->id.'/receipt'];
    }
}
