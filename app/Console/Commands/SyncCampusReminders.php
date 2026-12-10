<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Campus\Modules;
use Illuminate\Console\Command;

class SyncCampusReminders extends Command
{
    protected $signature = 'kampuskit:sync-campus-reminders';

    protected $description = 'Sinkronkan pengingat kelas dan event dalam aplikasi';

    public function handle(\App\Services\SyncCampusReminders $sync): int
    {
        if (! Modules::ready('reminders')) {
            $this->warn('Migration campus belum diterapkan.');

            return self::SUCCESS;
        }
        $count = 0;
        $failed = 0;
        User::select('id')->chunkById(100, function ($users) use ($sync, &$count, &$failed) {
            foreach ($users as $user) {
                try {
                    $count += $sync->forUser($user);
                } catch (\Throwable $e) {
                    report($e);
                    $failed++;
                }
            }
        });
        $this->info("{$count} pengingat baru; {$failed} gagal.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
