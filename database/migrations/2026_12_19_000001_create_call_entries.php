<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['fellowship_reviewer','essay_judge'] as $role) {
            \Illuminate\Support\Facades\DB::table('roles')->insertOrIgnore(['key'=>$role,
                'label'=>config("permissions.roles.$role.label"),'is_staff'=>true,'created_at'=>now(),'updated_at'=>now()]);
        }
        Schema::create('call_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 24);
            $t->unique(['user_id','kind']);
            $t->string('reference')->unique();
            $t->longText('answers');
            $t->string('document')->nullable();
            $t->integer('step')->default(0);
            $t->integer('revision')->default(0);
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('payment_id')->nullable()->constrained('payments');
            $t->text('checkout')->nullable();
            $t->timestamps();
        });
        Schema::create('call_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->constrained('call_entries')->cascadeOnDelete();
            $t->foreignId('reviewer_id')->constrained('users');
            $t->unique(['entry_id','reviewer_id']);
            $t->json('scores');
            $t->text('notes');
            $t->decimal('total',5,2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('roles')->whereIn('key',['essay_judge','fellowship_reviewer'])->delete();
        Schema::dropIfExists('call_reviews');
        Schema::dropIfExists('call_entries');
    }
};
