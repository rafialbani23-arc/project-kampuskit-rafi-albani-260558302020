<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('category');
            $t->string('phone', 30);
            $t->string('visibility')->default('private');
            $t->text('notes')->nullable();
            $t->string('source_url', 2000)->nullable();
            $t->timestamps();
            $t->index(['visibility', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_contacts');
    }
};
