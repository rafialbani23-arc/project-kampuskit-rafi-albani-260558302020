<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_listings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('description');
            $t->string('category');
            $t->unsignedBigInteger('price');
            $t->string('status')->default('available');
            $t->string('contact_type');
            $t->string('contact_value');
            $t->boolean('allow_contact')->default(false);
            $t->string('image_path')->nullable();
            $t->timestamps();
            $t->index(['status', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_listings');
    }
};
