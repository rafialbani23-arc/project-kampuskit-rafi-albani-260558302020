<?php

namespace App\Support\Campus;

use App\Models\CampusPreference;
use Illuminate\Support\Facades\Schema;

class ThemePreference
{
    public static function current(): string
    {
        if (! auth()->check() || ! Schema::hasTable('campus_preferences')) {
            return 'light';
        }

        return CampusPreference::where('user_id', auth()->id())->value('theme') === 'dark' ? 'dark' : 'light';
    }
}
