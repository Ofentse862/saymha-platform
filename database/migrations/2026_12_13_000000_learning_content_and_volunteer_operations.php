<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Course content is written by SAYMHA's learning administrators. None is supplied by the platform.
        Schema::create('lessons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(1);
            $t->string('title');
            $t->longText('body');                 // Markdown; raw HTML is stripped when rendered
            $t->unsignedSmallInteger('minutes')->nullable();
            $t->boolean('is_published')->default(false);
            $t->timestamps();
            $t->index(['course_id', 'position']);
        });

        Schema::create('quiz_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(1);
            $t->text('prompt');
            $t->json('options');                  // list of answer texts
            $t->json('correct');                  // list of correct option indexes
            $t->text('explanation')->nullable();
            $t->boolean('is_published')->default(false);
            $t->timestamps();
        });

        Schema::create('lesson_completions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrolment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $t->timestamp('completed_at');
            $t->unique(['enrolment_id', 'lesson_id']);
        });

        Schema::create('quiz_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrolment_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('score');
            $t->boolean('passed');
            $t->json('answers')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::table('courses', function (Blueprint $t) {
            $t->unsignedTinyInteger('max_attempts_per_day')->default(5);
        });

        // Volunteer roles published and managed from administration.
        Schema::create('volunteer_roles', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('department');                       // key in config/volunteering.php
            $t->text('summary');
            $t->text('requirements')->nullable();
            $t->string('commitment')->nullable();
            $t->string('mode')->nullable();
            $t->string('province')->nullable();
            $t->string('status')->default('draft');         // draft, open, closed
            $t->date('closes_on')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('status');
        });

        // Contribution records kept by the volunteer and confirmed by a coordinator.
        Schema::create('volunteer_hours', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('worked_on');
            $t->decimal('hours', 4, 2);
            $t->string('activity', 500);
            $t->string('status')->default('pending');       // pending, approved, rejected
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 500)->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });

        Schema::create('contribution_certificates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('reference')->unique();
            $t->decimal('hours', 6, 2);
            $t->string('department')->nullable();
            $t->date('period_from');
            $t->date('period_to');
            $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('issued_at');
            $t->timestamp('revoked_at')->nullable();
        });

        Schema::table('payments', function (Blueprint $t) {
            $t->unsignedInteger('refunded_cents')->default(0);
            $t->timestamp('refunded_at')->nullable();
            $t->string('failure_note')->nullable();
            $t->unsignedTinyInteger('attempts')->default(0);
        });

        Schema::create('webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('event_key')->unique();     // provider event plus reference: processed once
            $t->string('event');
            $t->timestamp('processed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn(['refunded_cents', 'refunded_at', 'failure_note', 'attempts']));
        Schema::dropIfExists('contribution_certificates');
        Schema::dropIfExists('volunteer_hours');
        Schema::dropIfExists('volunteer_roles');
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn('max_attempts_per_day'));
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('lesson_completions');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('lessons');
    }
};
