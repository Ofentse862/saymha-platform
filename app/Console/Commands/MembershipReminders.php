<?php

namespace App\Console\Commands;

use App\Models\Relationship;
use App\Notifications\MembershipReminder;
use Illuminate\Console\Command;

class MembershipReminders extends Command
{
    protected $signature = 'saymha:membership-reminders';

    protected $description = 'Remind members whose membership ends soon, and mark lapsed memberships as expired. Run daily.';

    public function handle(): int
    {
        $sent = 0;
        Relationship::with('user')->where('kind', 'membership')->whereIn('status', ['active', 'expired'])->whereNotNull('expires_at')->each(function (Relationship $rel) use (&$sent) {
            $days = now()->startOfDay()->diffInDays($rel->expires_at->copy()->startOfDay(), false);
            $stage = $days < 0 ? 3 : ($days <= 7 ? 2 : ($days <= 30 ? 1 : 0));
            if ($stage === 3 && $rel->status === 'active') {
                $rel->status = 'expired';
            }
            if ($stage > $rel->reminder_stage && $rel->user) {
                $rel->user->notify(new MembershipReminder($rel, match ($stage) {
                    1 => 'Your SAYMHA membership ends on '.$rel->expires_at->format('j F Y'),
                    2 => 'Your SAYMHA membership ends in '.max($days, 0).' days',
                    default => 'Your SAYMHA membership has ended',
                }));
                $rel->reminder_stage = $stage;
                $sent++;
            }
            $rel->save();
        });
        $this->info("Reminders sent: $sent");

        return self::SUCCESS;
    }
}
