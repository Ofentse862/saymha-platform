<?php

namespace App\Models;

use App\Services\Paystack;
use Illuminate\Database\Eloquent\Model;

class CallEntry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['answers'=>'encrypted:array', 'submitted_at'=>'datetime', 'checkout'=>'encrypted'];
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public static function deadline(string $kind)
    {
        return \Illuminate\Support\Carbon::parse($kind === 'essay' ? config('calls.essay_close') : '2027-01-31', 'Africa/Johannesburg')->endOfDay();
    }

    public static function payable(): bool
    {
        return config('calls.essay_approved') === true && Paystack::enabled()
            && (!app()->isProduction() || str_starts_with(config('services.paystack.secret'), 'sk_live_'));
    }

    public function scopeEligible($query)
    {
        return $query->whereNotNull('submitted_at')->where(fn ($q) => $q->where('kind','fellowship')
            ->orWhereHas('payment', fn ($p) => $p->where('status','paid')->where('refunded_cents',0)
                ->where('paid_at','<=',self::deadline('essay')->setTimezone(config('app.timezone')))
                ->where('purpose','essay')->where('amount_cents',5000)->where('currency','ZAR')));
    }
}
