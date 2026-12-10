<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->string('kind');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->text('response')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['requester_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
        DB::statement("CREATE UNIQUE INDEX review_requests_one_pending ON review_requests (requester_id,kind,subject_type,subject_id) WHERE status = 'pending'");
    }

    public function down(): void
    {
        Schema::dropIfExists('review_requests');
    }
};
