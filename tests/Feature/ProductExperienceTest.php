<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Record;
use App\Models\Role;
use App\Models\User;
use App\Support\Hub;
use Database\Seeders\CourseSeeder;
use Database\Seeders\DemonstrationSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductExperienceTest extends TestCase
{
    use RefreshDatabase;

    private function opp(array $d = [], string $title = 'Test call', string $status = 'published'): Record
    {
        return Record::create(['type' => 'opportunity', 'title' => $title, 'status' => $status, 'data' => $d + ['category' => 'Volunteer opportunities', 'opp_status' => 'Open', 'summary' => 'A summary.', 'apply_kind' => 'volunteer']]);
    }

    public function test_empty_hub_explains_standing_pathways_and_is_not_blank(): void
    {
        $this->get('/opportunities')->assertOk()->assertSee('No call is published at the moment')->assertSee('Volunteer with SAYMHA');
    }

    public function test_only_published_opportunities_are_listed_and_unpublished_detail_is_404(): void
    {
        $pub = $this->opp([], 'Visible call');
        $draft = $this->opp([], 'Hidden draft call', 'draft');
        $this->get('/opportunities')->assertSee('Visible call')->assertDontSee('Hidden draft call');
        $this->get('/opportunities/'.$draft->id)->assertNotFound();
        $this->get(Hub::url($pub))->assertOk()->assertSee('Visible call');
    }

    public function test_search_category_and_status_filters_work(): void
    {
        $this->opp(['category' => 'Fellowships'], 'Alpha fellowship');
        $this->opp(['category' => 'Research opportunities', 'opp_status' => 'Closed'], 'Beta research');
        $this->get('/opportunities?q=alpha')->assertSee('Alpha fellowship')->assertDontSee('Beta research');
        $this->get('/opportunities?category=Research+opportunities')->assertSee('Beta research')->assertDontSee('Alpha fellowship');
        $this->get('/opportunities?status=Closed')->assertSee('Beta research')->assertDontSee('Alpha fellowship');
        $this->get('/opportunities?q=zzzz')->assertSee('No opportunity matches your search');
    }

    public function test_past_deadline_is_closed_automatically_and_archived_is_hidden_by_default(): void
    {
        $late = $this->opp(['deadline' => now()->subDays(3)->toDateString()], 'Lapsed call');
        $this->opp(['opp_status' => 'Archived'], 'Archived call');
        $this->assertSame('Closed', Hub::status($late));
        $this->assertNull(Hub::applyUrl($late));
        $this->get('/opportunities')->assertSee('Lapsed call')->assertDontSee('Archived call');
        $this->get('/opportunities?status=Archived')->assertSee('Archived call');
        $this->get(Hub::url($late))->assertSee('not accepting applications');
    }

    public function test_apply_link_follows_pathway_and_external_links_must_be_https(): void
    {
        $this->assertSame('/apply/fellowship?for=1', Hub::applyUrl($this->opp(['apply_kind' => 'fellowship'])));
        $ext = $this->opp(['apply_kind' => 'external', 'apply_url' => 'javascript:alert(1)']);
        $this->assertNull(Hub::applyUrl($ext));
        $ok = $this->opp(['apply_kind' => 'external', 'apply_url' => 'https://example.org/apply']);
        $this->assertSame('https://example.org/apply', Hub::applyUrl($ok));
    }

    public function test_application_is_linked_to_the_call_and_reused_per_call(): void
    {
        $u = User::factory()->create();
        $call = $this->opp(['apply_kind' => 'fellowship'], 'Cohort call');
        $other = $this->opp(['apply_kind' => 'fellowship'], 'Other call');
        $this->actingAs($u)->get('/apply/fellowship?for='.$call->id)->assertRedirect();
        $this->actingAs($u)->get('/apply/fellowship?for='.$call->id)->assertRedirect();
        $this->actingAs($u)->get('/apply/fellowship?for='.$other->id)->assertRedirect();
        $this->assertSame(2, Application::where('user_id', $u->id)->where('kind', 'fellowship')->count());
        $a = Application::where('user_id', $u->id)->first();
        $this->assertSame($call->id, $a->target()->id);
    }

    public function test_application_cannot_be_linked_to_unpublished_or_unknown_records(): void
    {
        $u = User::factory()->create();
        $draft = $this->opp([], 'Draft', 'draft');
        $this->actingAs($u)->get('/apply/editorial?for='.$draft->id)->assertNotFound();
        $this->actingAs($u)->get('/apply/editorial?for=99999')->assertNotFound();
        $this->assertSame(0, Application::count());
    }

    public function test_editorial_submission_flow_and_tracking(): void
    {
        Storage::fake('local');
        $u = User::factory()->create();
        $this->actingAs($u)->get('/apply/editorial')->assertRedirect();
        $a = Application::first();
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/1", ['category' => 'Essay', 'title' => 'On listening', 'summary' => 'A short argument.'])->assertRedirect();
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/2", ['bio' => 'Writer.'])->assertRedirect();
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/3", ['manuscript' => UploadedFile::fake()->create('m.pdf', 100, 'application/pdf')])->assertRedirect();
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/4", ['decl_original' => 1, 'decl_editorial' => 1, 'decl_popia' => 1])->assertRedirect();
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/submit")->assertRedirect();
        $a->refresh();
        $this->assertSame('submitted', $a->status);
        $this->assertStringStartsWith('SAY-E-', $a->reference);
        $this->assertSame('Essay', $a->category);
        $this->actingAs($u)->get("/my-saymha/applications/{$a->id}")->assertSee('Editorial Office Submission')->assertSee('SAYMHA has received your application');
    }

    public function test_editorial_review_requires_its_own_permission_and_acceptance_is_not_a_relationship(): void
    {
        $this->seed(RoleSeeder::class);
        $author = User::factory()->create();
        $a = Application::create(['user_id' => $author->id, 'kind' => 'editorial', 'status' => 'submitted', 'reference' => 'SAY-E-1', 'data' => []]);
        $volunteerReviewer = User::factory()->create();
        $volunteerReviewer->roles()->attach(Role::where('key', 'volunteer_coordinator')->first());
        $this->actingAs($volunteerReviewer)->get("/admin/applications/{$a->id}")->assertNotFound();
        $editor = User::factory()->create();
        $editor->roles()->attach(Role::where('key', 'research_editor')->first());
        $this->actingAs($editor)->post("/admin/applications/{$a->id}/approve", ['note' => 'Accepted for review stage.'])->assertRedirect();
        $a->refresh();
        $this->assertSame('approved', $a->status);
        $this->assertSame('Accepted', $a->statusLabel());
        $this->assertSame(0, $author->relationships()->count());
    }

    public function test_fellowship_applications_are_reviewed_by_content_editors_only(): void
    {
        $this->seed(RoleSeeder::class);
        $u = User::factory()->create();
        $a = Application::create(['user_id' => $u->id, 'kind' => 'fellowship', 'status' => 'submitted', 'reference' => 'SAY-F-1', 'data' => []]);
        $member = User::factory()->create();
        $member->roles()->attach(Role::where('key', 'membership_reviewer')->first());
        $this->actingAs($member)->get("/admin/applications/{$a->id}")->assertNotFound();
        $ce = User::factory()->create();
        $ce->roles()->attach(Role::where('key', 'content_editor')->first());
        $this->actingAs($ce)->get("/admin/applications/{$a->id}")->assertOk();
    }

    public function test_applicants_cannot_open_each_others_applications(): void
    {
        $a = Application::create(['user_id' => User::factory()->create()->id, 'kind' => 'editorial', 'status' => 'draft', 'data' => []]);
        $this->actingAs(User::factory()->create())->get("/my-saymha/applications/{$a->id}")->assertNotFound();
    }

    public function test_chapters_directory_separates_established_from_open_to_establish(): void
    {
        $this->get('/chapters')->assertOk()->assertSee('Open to establish')->assertDontSee('>Established<', false);
        Record::create(['type' => 'chapter', 'title' => 'Campus Chapter', 'status' => 'published', 'data' => ['province' => 'Gauteng', 'summary' => 'A chapter.']]);
        $this->get('/chapters')->assertSee('Campus Chapter')->assertSee('Established');
    }

    public function test_open_learning_has_been_removed_everywhere(): void
    {
        $this->seed(CourseSeeder::class);
        $this->seed(\Database\Seeders\CatalogueSeeder::class);
        foreach (['/oli', '/oli/mind-and-wellbeing', '/oli/neurodiversity-and-inclusion'] as $gone) {
            $this->get($gone)->assertNotFound();
        }
        foreach (['/', '/learning', '/courses', '/about', '/sitemap.xml'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringNotContainsStringIgnoringCase('open learning', $html, $page);
            $this->assertStringNotContainsString('/oli', $html, $page);
        }
        $this->assertSame(0, \App\Models\Course::where('code', 'like', 'OL-%')->count());
    }

    public function test_fellowship_directory_and_cohort_page(): void
    {
        $c = Record::create(['type' => 'cohort', 'title' => 'Cohort A', 'status' => 'published', 'data' => ['cohort_status' => 'Applications open', 'summary' => 'Overview.', 'deadline' => now()->addDays(5)->toDateString()]]);
        $this->get('/fellowships')->assertSee('Cohort A');
        $this->get(Hub::url($c))->assertOk()->assertSee('Apply to this cohort');
        $closed = Record::create(['type' => 'cohort', 'title' => 'Cohort B', 'status' => 'published', 'data' => ['cohort_status' => 'Completed', 'summary' => 'Done.']]);
        $this->get(Hub::url($closed))->assertSee('Applications are not open')->assertDontSee('Apply to this cohort');
    }

    public function test_editorial_page_lists_calls_and_publications_at_their_true_stage(): void
    {
        $this->opp(['category' => 'Book chapter calls'], 'Chapter call');
        $p = Record::create(['type' => 'publication', 'title' => 'Planned volume', 'status' => 'published', 'data' => ['pub_kind' => 'Edited volume', 'pub_status' => 'Planned', 'summary' => 'Not published.']]);
        $this->get('/editorial')->assertOk()->assertSee('Chapter call')->assertSee('Planned volume')->assertSee('Planned');
        $this->get(Hub::url($p))->assertSee('not receiving submissions')->assertDontSee('Submit a chapter or article');
    }

    public function test_demonstration_data_is_labelled_removable_and_refused_in_production(): void
    {
        $this->seed(CourseSeeder::class);
        $this->artisan('saymha:demo', ['--password' => 'Demo-Pass-1234'])->assertSuccessful();
        $this->assertGreaterThan(8, Record::where('type', 'opportunity')->count());
        $this->assertSame(0, Record::where('data->illustrative', '!=', 'Yes')->whereIn('type', ['opportunity', 'cohort', 'publication'])->count());
        $this->get('/opportunities')->assertSee('Illustrative record');
        $this->artisan('saymha:demo', ['--remove' => true])->assertSuccessful();
        $this->assertSame(0, Record::count());
        $this->assertSame(0, User::where('email', 'like', '%@'.DemonstrationSeeder::DOMAIN)->count());
        $this->app['env'] = 'production';
        $this->artisan('saymha:demo')->assertFailed();
    }

    public function test_sitemap_lists_new_sections_and_every_new_page_has_one_h1(): void
    {
        $this->get('/sitemap.xml')->assertSee('/opportunities')->assertSee('/editorial')->assertSee('/fellowships');
        foreach (['/opportunities', '/editorial', '/fellowships', '/chapters'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $path);
            $this->assertStringNotContainsString('Lorem', $html);
        }
    }

    public function test_programme_directory_detail_and_related_opportunities(): void
    {
        $p = Record::create(['type' => 'programme', 'title' => 'Test Programme', 'status' => 'published', 'data' => ['nature' => 'Campaign', 'programme_status' => 'Ongoing', 'summary' => 'About it.', 'activities' => 'Things done.']]);
        $this->opp(['programme' => 'Test Programme'], 'Linked call');
        $this->get('/programmes')->assertSee('Test Programme');
        $this->get(Hub::url($p))->assertOk()->assertSee('Things done.')->assertSee('Linked call');
        Record::create(['type' => 'programme', 'title' => 'Hidden', 'status' => 'draft', 'data' => []]);
        $this->get('/programmes/'.(Record::where('title', 'Hidden')->first()->id))->assertNotFound();
    }

    public function test_dashboard_lists_what_needs_attention(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/my-saymha')->assertSee('Nothing is waiting on you');
        Application::create(['user_id' => $u->id, 'kind' => 'fellowship', 'status' => 'info_required', 'reference' => 'SAY-F-9', 'data' => []]);
        $this->actingAs($u)->get('/my-saymha')->assertSee('Fellowship and cohort')->assertSee('needs more from you');
    }

    public function test_catalogue_has_the_sixteen_founder_courses_with_exact_codes_and_prices(): void
    {
        $this->seed(CourseSeeder::class);
        $this->seed(\Database\Seeders\CatalogueSeeder::class);
        $expected = ['CLR-YML' => 45000, 'CLR-NDI' => 55000, 'CLR-ETP' => 45000, 'CLR-CYP' => 55000, 'CLR-PMA' => 55000, 'CLR-RMA' => 65000, 'CLR-GWR' => 45000, 'CLR-SPR' => 50000,
            'CLR-MDA' => 45000, 'CLR-GBL' => 45000, 'CLR-YDP' => 50000, 'CLR-PFR' => 50000, 'CLR-EDR' => 45000, 'CLR-YLG' => 50000, 'CLR-SDM' => 50000, 'CLR-YMP' => 50000];
        foreach ($expected as $code => $cents) {
            $c = \App\Models\Course::where('code', $code)->first();
            $this->assertNotNull($c, $code);
            $this->assertSame($cents, $c->fee_cents, $code);
            if ($c->availability === 'outline') {
                $this->assertNotEmpty($c->objectives);
                $this->assertNotEmpty($c->syllabus);
            }
        }
        $this->assertSame('Understanding Neurodiversity: Cognitive Differences, Learning and Inclusion', \App\Models\Course::where('code', 'CLR-NDI')->value('title'));
        $this->get('/courses')->assertOk()->assertSee('CLR-GWR')->assertSee('R650');
        $this->get('/courses?level=Advanced')->assertSee('CLR-YMP')->assertDontSee('CLR-GWR');
    }

    public function test_outline_courses_show_their_syllabus_and_cannot_be_enrolled_or_paid_for(): void
    {
        $this->seed(CourseSeeder::class);
        $this->seed(\Database\Seeders\CatalogueSeeder::class);
        $this->get('/courses/clr-gwr')->assertOk()->assertSee('Module 1')->assertSee('still being written');
        $u = User::factory()->create();
        $this->actingAs($u)->post('/enrol/clr-gwr')->assertRedirect('/courses/clr-gwr');
        $this->assertSame(0, \App\Models\Enrolment::count());
        $this->assertSame(0, \App\Models\Payment::count());
        // The first published lesson opens enrolment.
        $c = \App\Models\Course::where('code', 'CLR-GWR')->first();
        \App\Models\Lesson::create(['course_id' => $c->id, 'position' => 1, 'title' => 'L', 'body' => 'Body', 'is_published' => true]);
        $this->actingAs($u)->post('/enrol/clr-gwr')->assertRedirect('/my-saymha/learning');
        $this->assertSame('pending_payment', \App\Models\Enrolment::first()->status);
        $this->assertSame(45000, \App\Models\Payment::first()->amount_cents);
    }

    public function test_all_sixteen_clr_courses_have_full_lessons_and_open_enrolment_once_content_is_seeded(): void
    {
        $this->seed(CourseSeeder::class);
        $this->seed(\Database\Seeders\CatalogueSeeder::class);
        $this->seed(\Database\Seeders\CourseContentSeeder::class);
        foreach (['GWR', 'SPR', 'MDA', 'GBL', 'YDP', 'PFR', 'EDR', 'YLG', 'SDM', 'YMP'] as $k) {
            $c = \App\Models\Course::where('code', 'CLR-'.$k)->firstOrFail();
            $this->assertSame('open', $c->availability, $k);
            $this->assertSame(6, $c->lessons()->count(), $k);
            $this->assertGreaterThanOrEqual(10, $c->questions()->count(), $k);
            $this->assertTrue($c->enrolmentOpen(), $k);
            $this->assertStringNotContainsString("n't", $c->lessons()->get()->pluck('body')->join(' '), $k);
        }
    }
}
