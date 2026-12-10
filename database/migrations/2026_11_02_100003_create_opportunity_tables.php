<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opportunities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('type');
            $t->string('organization');
            $t->string('location')->nullable();
            $t->text('description');
            $t->date('deadline')->nullable();
            $t->string('url', 2000)->nullable();
            $t->timestamps();
            $t->index(['type', 'deadline']);
        });
        Schema::create('opportunity_marks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $t->string('status')->default('saved');
            $t->timestamps();
            $t->unique(['user_id', 'opportunity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunity_marks');
        Schema::dropIfExists('opportunities');
    }
};
