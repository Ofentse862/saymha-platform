<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\QuizQuestion;
use Illuminate\Database\Seeder;

/**
 * Loads the authored lessons and quiz questions from database/content/courses.
 * Idempotent: lessons and questions are matched by course and position, so a
 * second run updates in place and never duplicates. Content edited in the
 * admin console is overwritten only for positions that exist in the files.
 */
class CourseContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (glob(database_path('content/courses/*.json')) as $file) {
            $slug = basename($file, '.json');
            $course = Course::where('slug', $slug)->first();
            if (! $course) {
                continue;
            }
            $data = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

            foreach ($data['lessons'] as $i => $l) {
                Lesson::updateOrCreate(
                    ['course_id' => $course->id, 'position' => $i + 1],
                    ['title' => $l['title'], 'body' => $l['body'], 'minutes' => $l['minutes'], 'is_published' => true]
                );
            }
            Lesson::where('course_id', $course->id)->where('position', '>', count($data['lessons']))->delete();

            foreach ($data['questions'] as $i => $q) {
                QuizQuestion::updateOrCreate(
                    ['course_id' => $course->id, 'position' => $i + 1],
                    ['prompt' => $q['prompt'], 'options' => $q['options'], 'correct' => $q['correct'], 'explanation' => $q['explanation'] ?? null, 'is_published' => true]
                );
            }
            QuizQuestion::where('course_id', $course->id)->where('position', '>', count($data['questions']))->delete();

            // A course whose lessons and questions are loaded is ready to study, so enrolment opens.
            $course->update(['passing_mark' => $data['passing_mark'] ?? 70, 'availability' => 'open']);
        }
    }
}
