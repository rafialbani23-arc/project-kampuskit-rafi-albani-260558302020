<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function edit(User $user)
    {
        return view('admin.users.edit', ['account' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
            'current_password' => 'required|current_password:web',
            'confirm_access' => 'accepted',
        ], ['current_password.current_password' => 'Password akun admin tidak sesuai.', 'confirm_access.accepted' => 'Konfirmasi perubahan akses terlebih dahulu.']);
        abort_unless(Schema::hasTable('academic_audit_logs'), 503, 'Penerapan migration riwayat perubahan diperlukan sebelum mengelola akses.');
        DB::transaction(function () use ($request, $user, $data) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            if ($account->role === $data['role']) {
                return;
            }
            if ($account->id === $request->user()->id || ($account->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1)) {
                throw ValidationException::withMessages(['role' => 'Akses admin akun sendiri atau admin terakhir tidak dapat diubah dari panel ini.']);
            }
            DB::table('academic_audit_logs')->insert([
                'actor_id' => $request->user()->id, 'student_id' => $account->id,
                'subject_type' => 'account', 'subject_id' => $account->id, 'action' => 'role_changed',
                'before' => json_encode(['role' => $account->role], JSON_THROW_ON_ERROR),
                'after' => json_encode(['role' => $data['role']], JSON_THROW_ON_ERROR),
                'reason' => 'Perubahan kewenangan melalui panel admin', 'created_at' => now(),
            ]);
            $account->forceFill(['role' => $data['role'], 'remember_token' => Str::random(60)])->save();
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $account->id)->delete();
            }
        });

        return to_route('admin.users.edit', $user)->with('status', 'Akses akun berhasil diperbarui.');
    }
}
