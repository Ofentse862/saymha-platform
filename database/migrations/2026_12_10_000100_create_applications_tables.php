<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->nullable()->unique();   // issued on submission
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind');                               // membership, volunteer
            $t->string('category')->nullable();
            $t->string('status')->default('draft');
            $t->json('data')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->text('decision_note')->nullable();           // shown to applicant
            $t->timestamps();
            $t->index(['kind', 'status']);
        });

        Schema::create('application_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained()->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('event');
            $t->text('note')->nullable();
            $t->boolean('internal')->default(false);          // internal notes are never shown to applicants
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_events');
        Schema::dropIfExists('applications');
    }
};
