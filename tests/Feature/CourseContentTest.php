<?php

namespace Tests\Feature;

use App\Models\Course;
use Database\Seeders\CourseContentSeeder;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_course_has_complete_passable_content(): void
    {
        $this->seed([CourseSeeder::class, CourseContentSeeder::class]);
        $this->assertGreaterThanOrEqual(8, Course::count());
        foreach (Course::with(['lessons', 'questions'])->where('availability', 'open')->get() as $course) {   // outline courses are listed without lessons until their content is written
            $this->assertGreaterThanOrEqual(5, $course->lessons->count(), $course->slug);
            $this->assertGreaterThanOrEqual(10, $course->questions->count(), $course->slug);
            foreach ($course->questions as $q) {
                $this->assertNotEmpty($q->correct, "$course->slug q$q->position");
                foreach ($q->correct as $idx) {
                    $this->assertArrayHasKey($idx, $q->options);
                }
                $this->assertGreaterThanOrEqual(2, count($q->options));
            }
        }
    }

    public function test_seeding_is_idempotent(): void
    {
        $this->seed([CourseSeeder::class, CourseContentSeeder::class]);
        $n = \App\Models\Lesson::count();
        $this->seed([CourseContentSeeder::class]);
        $this->assertSame($n, \App\Models\Lesson::count());
    }

    public function test_content_has_no_helpline_numbers_or_stray_references(): void
    {
        foreach (glob(database_path('content/courses/*.json')) as $f) {
            $text = file_get_contents($f);
            $this->assertDoesNotMatchRegularExpression('/\b0800[\s\d]{6,}|\b0\d{2}[\s-]?\d{3}[\s-]?\d{4}\b/', $text, $f);
            $this->assertStringNotContainsStringIgnoringCase('get-help', $text);
            $this->assertStringNotContainsStringIgnoringCase('lorem', $text);
        }
    }

    public function test_public_course_page_outline_matches_the_real_lessons(): void
    {
        $this->seed([CourseSeeder::class, CourseContentSeeder::class]);
        $first = \App\Models\Course::where('slug', 'course-1')->first()->lessons()->orderBy('position')->first();
        $this->get('/course-1')->assertOk()->assertSee($first->title)->assertSee('Assessment');
    }
}
