<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\Relationship;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\PaymentReceived;
use Illuminate\Support\Facades\DB;

/** Annual paid membership: the fee, the invoice, activation on confirmed payment, renewal and expiry. */
class Membership
{
    public const DEFAULT_FEE_CENTS = 18000;   // R180 a year
    public const RENEWAL_WINDOW_DAYS = 60;

    public static function feeCents(): int
    {
        return max(0, (int) Setting::get('membership.fee_cents', self::DEFAULT_FEE_CENTS));
    }

    /** Whole rand for display, e.g. 180. */
    public static function feeRands(): string
    {
        return rtrim(rtrim(number_format(self::feeCents() / 100, 2, '.', ''), '0'), '.');
    }

    /** One open invoice per membership; a failed one is reused and made retryable. */
    public static function invoice(Relationship $rel): Payment
    {
        $p = Payment::where('purpose', 'membership')->where('purpose_id', $rel->id)->whereIn('status', ['pending', 'failed'])->latest('id')->first();
        if ($p) {
            $p->update(['status' => 'pending', 'amount_cents' => self::feeCents()]);

            return $p;
        }

        return Payment::create(['user_id' => $rel->user_id, 'purpose' => 'membership', 'purpose_id' => $rel->id, 'amount_cents' => self::feeCents(), 'status' => 'pending']);
    }

    public static function canRenew(Relationship $rel): bool
    {
        if ($rel->kind !== 'membership' || ! in_array($rel->status, ['active', 'expired'], true)) {
            return false;
        }

        return ! $rel->expires_at || $rel->expires_at->lte(now()->addDays(self::RENEWAL_WINDOW_DAYS));
    }

    /** Called once a payment is confirmed with Paystack. Idempotent per payment. */
    public static function activate(Payment $p): void
    {
        $rel = Relationship::lockForUpdate()->find($p->purpose_id);
        if (! $rel || $rel->user_id !== $p->user_id || $rel->kind !== 'membership') {
            return;
        }
        $base = ($rel->expires_at && $rel->expires_at->isFuture() && $rel->status === 'active') ? $rel->expires_at : now();
        $rel->forceFill([
            'status' => 'active',
            'approved_at' => $rel->approved_at ?? now(),
            'expires_at' => $base->copy()->addYear(),
            'member_number' => $rel->member_number ?? 'SAY-MBR-'.now()->format('Y').'-'.str_pad((string) $rel->id, 5, '0', STR_PAD_LEFT),
            'reminder_stage' => 0,
        ])->save();
        DB::table('audit_logs')->insert(['actor_id' => null, 'action' => 'membership.activated', 'subject_type' => 'relationship', 'subject_id' => $rel->id, 'ip' => null, 'created_at' => now()]);
    }

    public static function receipt(Payment $p): void
    {
        if ($p->user_id && ($u = User::find($p->user_id))) {
            $u->notify(new PaymentReceived($p));
        }
    }
}
