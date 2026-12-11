<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Learning Collections and levels for the existing courses. No course is created, removed or re-priced. */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $t) {
            $t->string('level')->nullable()->after('slug');
            $t->string('code')->nullable()->unique()->after('slug');
            $t->string('availability')->default('open');     // open, or outline while lessons are still being written
            $t->json('objectives')->nullable();
            $t->json('syllabus')->nullable();
        });
        $map = [
            'course-1' => 'Foundation', 'course-2' => 'Foundation', 'course-3' => 'Foundation',
            'course-4' => 'Foundation', 'course-5' => 'Intermediate', 'course-6' => 'Intermediate',
            'course-7' => 'Intermediate', 'course-8' => 'Advanced',
        ];
        $codes = ['course-2' => 'CLR-YML', 'course-3' => 'CLR-NDI', 'course-5' => 'CLR-ETP', 'course-6' => 'CLR-CYP', 'course-7' => 'CLR-PMA', 'course-8' => 'CLR-RMA'];
        foreach ($map as $slug => $level) {
            DB::table('courses')->where('slug', $slug)->update(['level' => $level, 'code' => $codes[$slug] ?? null]);
        }
        DB::table('courses')->where('slug', 'course-3')->update(['title' => 'Understanding Neurodiversity: Cognitive Differences, Learning and Inclusion']);
        (new \Database\Seeders\CatalogueSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn(['level', 'code', 'availability', 'objectives', 'syllabus']));
    }
};
