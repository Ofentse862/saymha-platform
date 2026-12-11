<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relationships', function (Blueprint $t) {
            $t->string('member_number')->nullable()->unique();
            $t->unsignedTinyInteger('reminder_stage')->default(0);   // 0 none, 1 thirty days, 2 seven days, 3 expired
        });
    }

    public function down(): void
    {
        Schema::table('relationships', fn (Blueprint $t) => $t->dropColumn(['member_number', 'reminder_stage']));
    }
};
