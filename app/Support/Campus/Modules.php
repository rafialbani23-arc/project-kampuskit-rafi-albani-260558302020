<?php

namespace App\Support\Campus;

use Illuminate\Support\Facades\Schema;

class Modules
{
    public const ALL = [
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
