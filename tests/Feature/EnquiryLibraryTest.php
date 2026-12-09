<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use Database\Seeders\LibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_partnership_enquiry_needs_no_account(): void
    {
        $this->post('/enquiries/partnership', ['name' => 'A', 'email' => 'a@example.test', 'organisation' => 'School X', 'subject' => 'School', 'message' => 'We would like to collaborate.'])->assertSessionHas('status');
        $this->assertSame('partnership', Enquiry::first()->kind);
    }

    public function test_enquiry_validates_and_honeypot_is_silently_dropped(): void
    {
        $this->post('/enquiries/contact', ['name' => '', 'email' => 'bad', 'message' => ''])->assertSessionHasErrors(['name', 'email', 'message']);
        $this->post('/enquiries/contact', ['website' => 'spam.test', 'name' => 'x', 'email' => 'x@example.test', 'message' => 'x']);
        $this->assertSame(0, Enquiry::count());
        $this->post('/enquiries/other', [])->assertNotFound();
    }

    public function test_library_lists_seeded_scholarship_and_searches(): void
    {
        $this->seed(LibrarySeeder::class);
        $this->get('/research-library')->assertOk()->assertSee('not SAYMHA publications')->assertSee('Targeting youth mental health');
        $this->get('/research-library?q=Mumbauer')->assertOk()->assertSee('Targeting youth mental health')->assertDontSee('Waves for Change');
        $this->get('/research-library?q=zzzzqq')->assertSee('No entries match');
    }
}
