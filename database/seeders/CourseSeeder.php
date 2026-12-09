<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (json_decode(file_get_contents(__DIR__.'/courses.json'), true) as $row) {
            Course::updateOrCreate(['slug' => $row['slug']], $row);   // fees stay editable afterwards; re-seeding is for setup only
        }
    }
}
