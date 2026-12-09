<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $t) {
            $t->id();
            $t->string('kind');                 // contact, partnership
            $t->string('name');
            $t->string('email');
            $t->string('organisation')->nullable();
            $t->string('subject')->nullable();
            $t->text('message');
            $t->string('status')->default('new'); // new, in_progress, closed
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('library_items', function (Blueprint $t) {
            $t->id();
            $t->string('title', 500);
            $t->json('authors')->nullable();
            $t->string('type')->default('External research');
            $t->string('doi')->nullable()->unique();
            $t->string('url')->nullable();
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_items');
        Schema::dropIfExists('enquiries');
    }
};
