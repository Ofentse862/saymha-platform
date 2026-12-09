<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'saymha:grant-role {email} {role=super_admin}';

    protected $description = 'Give an existing, verified account a staff role. The first super administrator is created this way; there are no default credentials.';

    public function handle(): int
    {
        $u = User::where('email', strtolower($this->argument('email')))->first();
        $role = Role::where('key', $this->argument('role'))->first();
        if (! $u || ! $role) {
            $this->error('Account or role not found. Register the account first and run the seeders.');

            return self::FAILURE;
        }
        if (! $u->hasVerifiedEmail()) {
            $this->error('The account email address is not verified.');

            return self::FAILURE;
        }
        $u->roles()->syncWithoutDetaching([$role->id]);
        \DB::table('audit_logs')->insert(['actor_id' => null, 'action' => 'role.granted_cli', 'subject_type' => 'user', 'subject_id' => $u->id, 'details' => json_encode(['role' => $role->key]), 'created_at' => now()]);
        $this->info("{$role->label} granted to {$u->email}.");

        return self::SUCCESS;
    }
}
