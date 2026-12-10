<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SyncTaskDeadlineNotifications;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

class SyncTaskDeadlines extends Command
{
    protected $signature = 'kampuskit:sync-deadlines';

    protected $description = 'Sinkronkan notifikasi deadline seluruh pengguna berdasarkan waktu Asia/Jakarta';

    public function handle(SyncTaskDeadlineNotifications $sync): int
    {
        $processed = 0;
        $created = 0;
        $failed = 0;

        User::query()->select('id')->chunkById(100, function (Collection $users) use ($sync, &$processed, &$created, &$failed): void {
            foreach ($users as $user) {
                $processed++;

                try {
                    $created += $sync->forUser($user);
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;
                    $this->error('Sinkronisasi pengguna ID '.$user->id.' gagal. Lihat log aplikasi untuk detail.');
                }
            }
        });

        $this->info("Sinkronisasi deadline selesai: {$processed} pengguna, {$created} notifikasi baru, {$failed} gagal.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
