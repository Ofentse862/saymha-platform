<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** One place that writes the audit log, so every sensitive action is recorded the same way. */
class Audit
{
    public static function log(string $action, ?int $actorId = null, ?string $type = null, ?int $id = null, array $details = [], ?string $ip = null): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actorId ?? auth()->id(), 'action' => $action, 'subject_type' => $type, 'subject_id' => $id,
            'details' => $details ? json_encode($details) : null, 'ip' => $ip ?? request()->ip(), 'created_at' => now(),
        ]);
    }
}
