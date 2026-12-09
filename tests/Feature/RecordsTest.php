<?php

namespace Tests\Feature;

use App\Models\Record;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordsTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        $this->seed(RoleSeeder::class);
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', 'content_editor')->first());

        return $u;
    }

    public function test_only_staff_with_content_rights_manage_records(): void
    {
        $this->seed(RoleSeeder::class);
        $this->actingAs(User::factory()->create())->get('/admin/records/chapter')->assertNotFound();
        $rev = User::factory()->create();
        $rev->roles()->attach(Role::where('key', 'membership_reviewer')->first());
        $this->actingAs($rev)->get('/admin/records/chapter')->assertNotFound();
    }

    public function test_unknown_type_is_404_and_invalid_data_is_refused(): void
    {
        $e = $this->editor();
        $this->actingAs($e)->get('/admin/records/nonsense')->assertNotFound();
        $this->actingAs($e)->post('/admin/records/chapter', ['title' => 'X', 'status' => 'published', 'data' => ['province' => 'Narnia']])->assertSessionHasErrors('data.province');
    }

    public function test_only_published_events_appear_publicly(): void
    {
        $e = $this->editor();
        $this->actingAs($e)->post('/admin/records/event', ['title' => 'Public Seminar', 'status' => 'published', 'data' => ['venue' => 'Online']])->assertRedirect('/admin/records/event');
        $this->actingAs($e)->post('/admin/records/event', ['title' => 'Draft Gathering', 'status' => 'draft'])->assertRedirect();
        auth()->logout();
        $this->get('/events')->assertOk()->assertSee('Public Seminar')->assertDontSee('Draft Gathering');
    }

    public function test_empty_events_page_does_not_invent_events(): void
    {
        $this->get('/events')->assertOk()->assertSee('no events scheduled');
    }

    public function test_programme_record_can_be_edited_and_audited(): void
    {
        $e = $this->editor();
        $this->actingAs($e)->post('/admin/records/programme', ['title' => 'P', 'status' => 'draft', 'data' => ['budget_rands' => '1000']]);
        $r = Record::first();
        $this->actingAs($e)->post("/admin/records/programme/{$r->id}", ['title' => 'P2', 'status' => 'published', 'data' => ['budget_rands' => '1500']]);
        $this->assertSame('P2', $r->fresh()->title);
        $this->assertSame('1500', (string) $r->fresh()->data['budget_rands']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'record.updated', 'subject_id' => $r->id]);
        $this->actingAs($e)->get("/admin/records/chapter/{$r->id}")->assertNotFound();   // wrong type
    }
}
