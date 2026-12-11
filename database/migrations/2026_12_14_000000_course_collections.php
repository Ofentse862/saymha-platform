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
            $t->string('collection')->nullable()->after('slug');
            $t->string('level')->nullable()->after('collection');
        });
        $map = [
            'course-1' => [null, 'Foundation'], 'course-2' => ['Mind and Wellbeing', 'Foundation'], 'course-3' => ['Neurodiversity and Inclusion', 'Foundation'],
            'course-4' => [null, 'Foundation'], 'course-5' => ['Mind and Wellbeing', 'Intermediate'], 'course-6' => ['Neurodiversity and Inclusion', 'Intermediate'],
            'course-7' => [null, 'Intermediate'], 'course-8' => [null, 'Advanced'],
        ];
        foreach ($map as $slug => [$collection, $level]) {
            DB::table('courses')->where('slug', $slug)->update(['collection' => $collection, 'level' => $level]);
        }
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn(['collection', 'level']));
    }
};
