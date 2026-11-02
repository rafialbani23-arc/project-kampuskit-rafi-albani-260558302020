<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('type');
            $t->string('category');
            $t->unsignedBigInteger('amount');
            $t->date('occurred_on');
            $t->timestamps();
            $t->index(['user_id', 'occurred_on']);
        });
        Schema::create('monthly_budgets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('month', 7);
            $t->unsignedBigInteger('amount');
            $t->timestamps();
            $t->unique(['user_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_budgets');
        Schema::dropIfExists('budget_transactions');
    }
};
