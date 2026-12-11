<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relationships', function (Blueprint $t) {
            $t->string('department')->nullable();                 // volunteering area of the placement
            $t->timestamp('requirements_cleared_at')->nullable(); // role-specific requirements confirmed
        });
    }

    public function down(): void
    {
        Schema::table('relationships', fn (Blueprint $t) => $t->dropColumn(['department', 'requirements_cleared_at']));
    }
};
