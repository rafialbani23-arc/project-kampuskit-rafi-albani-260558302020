<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('academic_year', 9);
            $table->unsignedInteger('semester_number');
            $table->timestamps();
            $table->index(['user_id', 'semester_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_semesters');
    }
};
