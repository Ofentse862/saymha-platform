<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContributionCertificate extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'reference', 'hours', 'department', 'period_from', 'period_to', 'issued_by', 'issued_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['period_from' => 'date', 'period_to' => 'date', 'issued_at' => 'datetime', 'revoked_at' => 'datetime', 'hours' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
