<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MakeAdmin extends Command
{
    protected $signature = 'kampuskit:make-admin {email : Email akun yang sudah terdaftar}';

    protected $description = 'Menetapkan akun existing sebagai administrator melalui server';

    public function handle(): int
    {
        if (! Schema::hasColumn('users', 'role')) {
            $this->error('Migration role belum diterapkan. Tidak ada akun yang diubah.');

            return self::FAILURE;
        }
        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Alamat email tidak valid.');

            return self::FAILURE;
        }
        $user = User::where('email', $email)->first();
        if (! $user) {
            $this->error('Akun belum terdaftar. Daftarkan akun melalui halaman register terlebih dahulu.');

            return self::FAILURE;
        }
        if ($user->isAdmin()) {
            $this->info('Akun sudah memiliki peran administrator.');

            return self::SUCCESS;
        }
        if (! Schema::hasTable('academic_audit_logs')) {
            $this->error('Migration riwayat akses diperlukan. Tidak ada akun yang diubah.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($user) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            if ($account->isAdmin()) {
                return;
            }
            DB::table('academic_audit_logs')->insert([
                'actor_id' => null, 'student_id' => $account->id, 'subject_type' => 'account', 'subject_id' => $account->id,
                'action' => 'role_changed', 'before' => json_encode(['role' => $account->role], JSON_THROW_ON_ERROR),
                'after' => json_encode(['role' => User::ROLE_ADMIN], JSON_THROW_ON_ERROR),
                'reason' => 'Penetapan administrator melalui perintah server kampuskit:make-admin', 'created_at' => now(),
            ]);
            $account->forceFill(['role' => User::ROLE_ADMIN, 'remember_token' => Str::random(60)])->save();
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $account->id)->delete();
            }
        });
        $this->info('Peran administrator berhasil diberikan. Gunakan halaman login yang sama.');

        return self::SUCCESS;
    }
}
