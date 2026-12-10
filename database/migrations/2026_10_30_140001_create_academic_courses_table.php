<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_semester_id')->constrained()->cascadeOnDelete();
            $table->string('course_name');
            $table->string('course_code')->nullable();
            $table->unsignedInteger('credits');
            $table->string('grade', 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_courses');
    }
};
