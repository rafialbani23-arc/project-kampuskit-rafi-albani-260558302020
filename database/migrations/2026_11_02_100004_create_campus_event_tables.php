<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('type');
            $t->string('organization');
            $t->string('location');
            $t->text('description');
            $t->dateTime('starts_at');
            $t->date('deadline')->nullable();
            $t->string('url', 2000)->nullable();
            $t->timestamps();
            $t->index(['type', 'starts_at']);
        });
        Schema::create('event_marks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('campus_event_id')->constrained()->cascadeOnDelete();
            $t->string('status')->default('interested');
            $t->timestamps();
            $t->unique(['user_id', 'campus_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_marks');
        Schema::dropIfExists('campus_events');
    }
};
