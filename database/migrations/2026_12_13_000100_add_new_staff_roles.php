<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Roles are defined in config/permissions.php; make sure existing installations hold every one of them. */
    public function up(): void
    {
        foreach (config('permissions.roles') as $key => $def) {
            if (! DB::table('roles')->where('key', $key)->exists()) {
                DB::table('roles')->insert(['key' => $key, 'label' => $def['label'], 'is_staff' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('key', 'finance_officer')->delete();
    }
};
