<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Paystack;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function pay(Request $r, Payment $payment, Paystack $ps)
    {
        abort_unless($payment->user_id === $r->user()->id, 404);
        abort_if($payment->status === 'paid', 403);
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

        $to = $p->purpose === 'membership' ? '/my-saymha/membership' : '/my-saymha/learning';

        return redirect($to)->with('status', $p->status === 'paid' ? 'Payment received. A receipt has been sent to your email address.' : 'Your payment has not been completed. You may try again.');
    }

    /** Paystack server-to-server notification. Signature is checked on the raw body. */
    public function webhook(Request $r, Paystack $ps)
    {
        if (! Paystack::validSignature($r->getContent(), $r->header('x-paystack-signature'))) {
            return response('', 401);
        }
        $event = $r->json('event');
        $ref = $r->json('data.reference');
        if (in_array($event, ['charge.success'], true) && $ref) {
            $ps->settle($ref);
        }

        return response('', 200);
    }
}
