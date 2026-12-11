<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['user_id', 'purpose', 'purpose_id', 'amount_cents', 'currency', 'status', 'provider', 'provider_reference', 'paid_at', 'payer_name', 'payer_email', 'refunded_cents', 'refunded_at', 'failure_note', 'attempts'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'refunded_at' => 'datetime'];
    }
}
