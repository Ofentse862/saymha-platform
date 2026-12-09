<?php

namespace Tests\Feature;

use App\Models\Course;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseFeesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CourseSeeder::class);
        Course::flushActiveCache();
    }

    public function test_course_page_shows_the_fee_stored_in_the_database(): void
    {
        $this->get('/course-2')->assertOk()->assertSee('R450')->assertSee('One payment');

        Course::where('slug', 'course-2')->update(['fee_cents' => 123400]);
        Course::flushActiveCache();

        $this->get('/course-2')->assertOk()->assertSee('<div class="price">R1,234</div>', false)->assertDontSee('<div class="price">R450</div>', false);
    }

    public function test_free_course_shows_free_and_no_fee(): void
    {
        $this->get('/course-1')->assertOk()->assertSee('Free')->assertSee('No fee');
    }

    public function test_listing_pages_follow_the_database_including_the_range(): void
    {
        Course::where('slug', 'course-3')->update(['fee_cents' => 99900]);
        Course::flushActiveCache();

        foreach (['/courses', '/learning', '/course-4'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/courses')->assertSee('Free to R999')->assertSee('<span class="fee">R999</span>', false);
    }

    public function test_inactive_course_shows_no_stale_fee(): void
    {
        Course::where('slug', 'course-8')->update(['is_active' => false]);
        Course::flushActiveCache();

        $this->get('/courses')->assertOk()->assertDontSee('R650');
    }
}
