<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->text('summary')->nullable();
            $t->string('audience')->nullable();
            $t->unsignedSmallInteger('hours');
            $t->unsignedInteger('fee_cents')->default(0);   // editable in administration
            $t->unsignedTinyInteger('passing_mark')->default(70);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('enrolments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->string('status');                          // pending_payment, active, completed, cancelled
            $t->unsignedTinyInteger('progress')->default(0);
            $t->unsignedTinyInteger('score')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'course_id']);
        });

        Schema::create('certificates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrolment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->string('reference')->unique();             // public verification code
            $t->timestamp('issued_at');
            $t->timestamp('revoked_at')->nullable();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('purpose');                         // course, donation, sponsorship
            $t->unsignedBigInteger('purpose_id')->nullable();
            $t->unsignedInteger('amount_cents');
            $t->string('currency', 3)->default('ZAR');
            $t->string('status')->default('pending');      // pending, paid, failed, refunded
            $t->string('provider')->default('paystack');
            $t->string('provider_reference')->nullable()->unique();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('enrolments');
        Schema::dropIfExists('courses');
    }
};
