<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });
        foreach (['notes', 'market_listings', 'forum_topics', 'forum_replies'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->timestamp('moderated_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['notes', 'market_listings', 'forum_topics', 'forum_replies'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropIndex(['moderated_at']));
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('moderated_at'));
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
    }
};
