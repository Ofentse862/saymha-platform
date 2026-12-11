<?php

namespace App\Support;

use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Relationship;
use App\Models\User;
use App\Notifications\PaymentRefunded;
use Illuminate\Support\Facades\DB;

/** Records a refund against a paid payment and withdraws what the payment had granted. */
class Refunds
{
    public static function record(Payment $p, int $amountCents, ?int $actorId, string $note): Payment
    {
        $amountCents = max(0, min($amountCents, $p->amount_cents - $p->refunded_cents));
        if ($amountCents === 0 || $p->status === 'refunded') {
            return $p;
        }
        DB::transaction(function () use ($p, $amountCents, $actorId, $note) {
            $p = Payment::lockForUpdate()->find($p->id);
            $total = min($p->amount_cents, $p->refunded_cents + $amountCents);
            $full = $total >= $p->amount_cents;
            $p->update(['refunded_cents' => $total, 'refunded_at' => now(), 'status' => $full ? 'refunded' : 'paid']);
            if ($full) {
                if ($p->purpose === 'membership') {
                    Relationship::where('id', $p->purpose_id)->where('user_id', $p->user_id)->update(['status' => 'expired', 'expires_at' => now()]);
                }
                if ($p->purpose === 'course') {
                    Enrolment::where('user_id', $p->user_id)->where('course_id', $p->purpose_id)->whereIn('status', ['active', 'pending_payment'])->update(['status' => 'cancelled']);
                }
            }
            Audit::log('payment.refunded', $actorId, 'payment', $p->id, ['cents' => $amountCents, 'full' => $full, 'note' => $note], $actorId ? null : '');
        });
        $p = $p->fresh();
        if ($p->user_id && ($u = User::find($p->user_id))) {
            $u->notify(new PaymentRefunded($p, $amountCents));
        }

        return $p;
    }
}
