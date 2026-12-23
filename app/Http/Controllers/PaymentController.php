<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\WebhookEvent;
use App\Support\Refunds;
use App\Services\Paystack;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function pay(Request $r, Payment $payment, Paystack $ps)
    {
        abort_unless($payment->user_id === $r->user()->id, 404);
        abort_unless(in_array($payment->status, ['pending', 'failed'], true), 403);
        if ($payment->purpose === 'essay') {
            return redirect('/apply/essay');
        }
        if ($payment->status === 'failed') {
            // A failed attempt may be retried with a fresh reference.
            $payment->update(['status' => 'pending', 'provider_reference' => null]);
        }
        if (! Paystack::enabled()) {
            return back()->with('status', 'Online payment is not available yet. Your place remains reserved.');
        }

        return redirect()->away($ps->initialize($payment, $r->user()->email, url('/payments/callback')));
    }

    public function callback(Request $r, Paystack $ps)
    {
        $p = $r->filled('reference') && Paystack::enabled() ? $ps->settle((string) $r->query('reference')) : null;
        if (! $p || $p->user_id !== $r->user()->id) {
            return redirect('/my-saymha/learning')->with('status', 'We could not confirm that payment yet. If you were charged, it will appear here once Paystack confirms it.');
        }

        if ($p->purpose === 'essay') {
            return redirect('/apply/essay');
        }
        $to = $p->purpose === 'membership' ? '/my-saymha/membership' : '/my-saymha/learning';

        return redirect($to)->with('status', $p->status === 'paid' ? 'Payment received. A receipt has been sent to your email address.' : 'Your payment has not been completed. You may try again.');
    }

    /**
     * Paystack server-to-server notification. The signature is checked on the raw body, and each
     * event is handled once, so a repeated delivery changes nothing.
     */
    public function webhook(Request $r, Paystack $ps)
    {
        if (! Paystack::validSignature($r->getContent(), $r->header('x-paystack-signature'))) {
            return response('', 401);
        }
        $event = (string) $r->json('event');
        $ref = (string) ($r->json('data.reference') ?: $r->json('data.transaction_reference'));
        $key = $event.':'.$ref.':'.($r->json('data.id') ?? '');
        if (WebhookEvent::where('event_key', $key)->exists()) {
            return response('', 200);
        }

        $conclusive = true;
        if (in_array($event, ['charge.success', 'charge.failed'], true) && $ref) {
            // settle() verifies with Paystack. A payment that is still pending afterwards is not recorded as handled,
            // so Paystack's retry can settle it later.
            $conclusive = ($ps->settle($ref)?->status ?? 'pending') !== 'pending';
        } elseif ($event === 'refund.processed' && $ref) {
            $p = Payment::where('provider_reference', $ref)->first();
            if ($p && $p->status === 'paid') {
                // A refund started from this platform is already recorded when Paystack confirms it. The
                // confirmation therefore only adds what the record does not yet show, never the full amount again.
                $confirmed = (int) $r->json('data.amount', $p->amount_cents - $p->refunded_cents);
                $shortfall = $confirmed - (int) $p->refunded_cents;
                if ($shortfall > 0) {
                    Refunds::record($p, $shortfall, null, 'Refund confirmed by Paystack');
                }
            }
        }
        if ($conclusive) {
            WebhookEvent::firstOrCreate(['event_key' => mb_substr($key, 0, 250)], ['event' => mb_substr($event, 0, 100)]);
        }

        return response('', 200);
    }
}
