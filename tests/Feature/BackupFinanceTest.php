<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackupFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_is_super_admin_only_and_lists_real_payments(): void
    {
        $this->seed(RoleSeeder::class);
        Payment::create(['purpose' => 'sponsorship', 'amount_cents' => 25000, 'payer_name' => 'Donor', 'status' => 'pending']);
        $ed = User::factory()->create();
        $ed->roles()->attach(Role::where('key', 'content_editor')->first());
        $this->actingAs($ed)->get('/admin/finance')->assertNotFound();
        $sa = User::factory()->create();
        $sa->roles()->attach(Role::where('key', 'super_admin')->first());
        $this->actingAs($sa)->get('/admin/finance')->assertOk()->assertSee('R250.00')->assertSee('Donor');
    }

    public function test_backup_command_writes_a_copy_and_prunes(): void
    {
        $dir = storage_path('app/private/backups');
        $tmp = tempnam(sys_get_temp_dir(), 'sq');
        file_put_contents($tmp, 'x');
        config(['database.connections.'.config('database.default').'.database' => $tmp]);
        $this->artisan('saymha:backup --keep=1')->assertSuccessful();
        $this->artisan('saymha:backup --keep=1')->assertSuccessful();
        $this->assertLessThanOrEqual(1, count(glob($dir.'/db-*')));
        foreach (glob($dir.'/db-*') as $f) {
            unlink($f);
        }
    }
}
