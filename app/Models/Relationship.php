<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Relationship extends Model
{
    protected $fillable = ['user_id', 'kind', 'category', 'status', 'approved_at', 'approved_by', 'expires_at', 'member_number', 'reminder_stage', 'department', 'requirements_cleared_at'];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'expires_at' => 'datetime', 'requirements_cleared_at' => 'datetime'];
    }
}
