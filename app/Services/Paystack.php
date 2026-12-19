<?php

namespace App\Services;

use App\Models\Enrolment;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Paystack integration. Card details never reach SAYMHA: the person pays on Paystack's page.
 * A payment is marked paid only after the amount and currency are confirmed with Paystack.
 */
class Paystack
{
    public static function enabled(): bool
    {
        return filled(config('services.paystack.secret'));
    }

    private function http()
    {
        return Http::withToken(config('services.paystack.secret'))->baseUrl(config('services.paystack.base'))->acceptJson()->timeout(20);
    }

    /** Returns the hosted payment page URL. */
    public function initialize(Payment $p, string $email, string $callback): string
    {
        $p->provider_reference ??= 'SAY-'.strtoupper(Str::random(14));
        $p->save();
        $res = $this->http()->post('/transaction/initialize', [
            'email' => $email, 'amount' => $p->amount_cents, 'currency' => $p->currency,
            'reference' => $p->provider_reference, 'callback_url' => $callback,
            'metadata' => ['payment_id' => $p->id, 'purpose' => $p->purpose],
        ]);
        abort_unless($res->ok() && ($res->json('status') === true), 502, 'Payment could not be started.');

        return $res->json('data.authorization_url');
    }

    /** Confirm with Paystack and settle the payment. Safe to call repeatedly. */
    public function settle(string $reference): ?Payment
    {
        $p = Payment::where('provider_reference', $reference)->first();
        if (! $p) {
            return null;
        }
        // Only an open payment can be settled. A paid or refunded payment is final, so a replayed
        // callback or webhook for an old reference cannot turn a refunded payment back into a paid one.
        if (! in_array($p->status, ['pending', 'failed'], true)) {
            return $p;
        }
        // Serialise concurrent settlement (webhook and callback arriving together).
        $lock = Cache::lock('settle:'.$p->id, 20);
        if (! $lock->get()) {
            return $p->fresh();
        }
        try {
            return $this->confirm($p, $reference);
        } finally {
            $lock->release();
        }
    }

    private function confirm(Payment $p, string $reference): ?Payment
    {
        $res = $this->http()->get('/transaction/verify/'.urlencode($reference));
        $d = $res->json('data') ?? [];
        if ($p->purpose === 'essay' && ($d['reference'] ?? null) !== $reference) {
            return $p->fresh();
        }
        if ($res->ok() && ($d['status'] ?? null) === 'success' && (int) ($d['amount'] ?? -1) === $p->amount_cents && strtoupper($d['currency'] ?? '') === $p->currency) {
            $verifiedAt = $p->purpose==='essay' && !empty($d['paid_at'])
                ? \Illuminate\Support\Carbon::parse($d['paid_at'])->setTimezone(config('app.timezone')) : now();
            DB::transaction(function () use ($p, $reference, $verifiedAt) {
                $p = Payment::lockForUpdate()->find($p->id);
                if ($p->provider_reference !== $reference || !in_array($p->status,['pending','failed'],true)) {
                    return;
                }
                $p->update(['status' => 'paid', 'paid_at' => $verifiedAt]);
                if ($p->purpose === 'membership') {
                    \App\Support\Membership::activate($p);
                }
                if ($p->purpose === 'course') {
                    Enrolment::where('user_id', $p->user_id)->where('course_id', $p->purpose_id)->where('status', 'pending_payment')->update(['status' => 'active']);
                }
                DB::table('audit_logs')->insert(['actor_id' => null, 'action' => 'payment.paid', 'subject_type' => 'payment', 'subject_id' => $p->id, 'ip' => null, 'created_at' => now()]);
            });
            if ($p->fresh()->status === 'paid') {
                \App\Support\Membership::receipt($p);
            }
        } elseif (($d['status'] ?? null) === 'failed' && $p->status==='pending') {
            // 'abandoned' is what Paystack reports before the customer has paid, so it stays pending and can be retried.
            $p->update(['status' => 'failed', 'failure_note' => mb_substr((string) ($d['gateway_response'] ?? 'Declined'), 0, 250)]);
            if ($p->user_id && ($u = \App\Models\User::find($p->user_id))) {
                $u->notify(new \App\Notifications\PaymentFailed($p));
            }
        }

        return $p->fresh();
    }

    /**
     * Ask Paystack to refund a settled payment, in full or in part. The local record changes only
     * after Paystack accepts the request, so a refused refund leaves the payment untouched.
     */
    public function refund(Payment $p, int $amountCents): bool
    {
        $res = $this->http()->post('/refund', ['transaction' => $p->provider_reference, 'amount' => $amountCents, 'currency' => $p->currency]);

        return $res->ok() && $res->json('status') === true;
    }

    /** Re-check a payment that is still pending with Paystack (used by the scheduled sweep). */
    public function recheck(Payment $p): ?Payment
    {
        return $p->provider_reference ? $this->settle($p->provider_reference) : null;
    }

    public static function validSignature(string $body, ?string $signature): bool
    {
        $secret = (string) config('services.paystack.secret');

        return $secret !== '' && $signature && hash_equals(hash_hmac('sha512', $body, $secret), $signature);
    }
}
