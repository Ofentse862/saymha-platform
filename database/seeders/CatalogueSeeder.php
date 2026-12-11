<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * Loads the certificate catalogue (founder's list of Centre for Learning and Research courses) and the free Open Learning
 * courses from database/content/catalogue.json. A course that does not exist is created as an outline: it is listed with
 * its objectives and syllabus, and enrolment stays closed until its first lesson is published. An existing course keeps
 * its fee and status; only its descriptive fields are refreshed.
 */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        foreach (json_decode(file_get_contents(database_path('content/catalogue.json')), true, 512, JSON_THROW_ON_ERROR) as $row) {
            $course = Course::where('slug', $row['slug'])->first();
            $descriptive = ['code' => $row['code'], 'title' => $row['title'], 'summary' => $row['summary'], 'audience' => $row['audience'], 'hours' => $row['hours'], 'level' => $row['level'], 'collection' => $row['collection'], 'objectives' => $row['objectives'], 'syllabus' => $row['syllabus']];
            if ($course) {
                $course->update($descriptive);
            } else {
                Course::create($descriptive + ['slug' => $row['slug'], 'fee_cents' => $row['fee_cents'], 'availability' => 'outline', 'is_active' => true]);
            }
        }
    }
}
