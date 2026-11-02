<?php

namespace App\Support\Campus;

use Illuminate\Support\Facades\Schema;

class Modules
{
    public const ALL = [
        'settings' => ['Pengaturan', '/settings', 'campus.settings', 'campus.settings', ['campus_preferences']],
        'hotline' => ['Hotline Darurat', '/hotline', 'campus.hotline', 'campus.hotline', ['emergency_contacts']],
        'forum' => ['Forum Diskusi', '/forum', 'campus.forum', 'campus.forum', ['forum_topics', 'forum_replies']],
        'marketplace' => ['Marketplace Mahasiswa', '/marketplace', 'campus.marketplace', 'campus.marketplace', ['market_listings', 'campus_preferences']],
        'events' => ['Event & Lomba', '/events', 'campus.events', 'campus.events', ['campus_events', 'event_marks', 'campus_preferences']],
        'opportunities' => ['Magang & Beasiswa', '/opportunities', 'campus.opportunities', 'campus.opportunities', ['opportunities', 'opportunity_marks']],
        'reminders' => ['Pengingat Jadwal', '/reminders', 'campus.reminders', 'campus.reminders', ['campus_preferences']],
        'budget' => ['Anggaran Kos', '/budget', 'campus.budget', 'campus.budget', ['budget_transactions', 'monthly_budgets']],
    ];

    public static function ready(string $key): bool
    {
        foreach (self::ALL[$key][4] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }
}
