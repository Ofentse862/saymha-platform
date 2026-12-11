<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\Paystack;
use Illuminate\Console\Command;

class PaymentsSweep extends Command
{
    protected $signature = 'saymha:payments-sweep';

    protected $description = 'Re-check payments that were started but never confirmed, in case a callback or webhook was missed';

    public function handle(Paystack $ps): int
    {
        if (! Paystack::enabled()) {
            $this->info('Paystack is not configured; nothing to do.');

            return self::SUCCESS;
        }
        $n = 0;
        Payment::where('status', 'pending')->whereNotNull('provider_reference')->where('created_at', '<', now()->subMinutes(15))->where('created_at', '>', now()->subDays(3))->limit(200)->get()
            ->each(function (Payment $p) use ($ps, &$n) {
                $p->increment('attempts');
                $ps->recheck($p);
                $n++;
            });
        $this->info("Checked $n payment(s).");

        return self::SUCCESS;
    }
}
