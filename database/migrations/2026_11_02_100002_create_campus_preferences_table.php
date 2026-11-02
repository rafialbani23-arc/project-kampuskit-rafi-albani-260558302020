<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('theme')->default('light');
            $t->boolean('schedule_notifications')->default(false);
            $t->boolean('event_notifications')->default(true);
            $t->unsignedSmallInteger('minutes_before')->default(15);
            $t->boolean('share_contact')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_preferences');
    }
};
