<x-dashboard-layout title="Kelola akses akun">
    <x-workspace.page-heading section="Manajemen pengguna" title="Kelola akses akun" :description="$account->name.' · '.$account->email" />
    @if(session('status'))<p role="status" class="notes-notice">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('admin.users.update', $account) }}" class="campus-panel admin-workspace admin-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()" @pagehide.window="reset()">
        @csrf @method('PUT')<x-editor.errors />
        <p>Administrator mengelola akun, data akademik resmi, penugasan, dan publikasi kampus. Mahasiswa mengelola ruang pribadinya dan membaca rekam akademik sendiri.</p>
        <x-editor.field name="role" label="Peran akun" type="select" required>@foreach(\App\Models\User::ROLE_LABELS as $value => $label)<option value="{{ $value }}" @selected(old('role', $account->role) === $value)>{{ $label }}</option>@endforeach</x-editor.field>
        <x-editor.field name="current_password" label="Password admin yang sedang login" type="password" required autocomplete="current-password" :old-input="false" />
        <label class="admin-confirm-access"><input type="checkbox" name="confirm_access" value="1" required> Saya memahami kewenangan yang diberikan kepada akun ini.</label>
        <div class="academic-actions"><button class="notes-primary-button" :disabled="submitting">Simpan akses</button><a href="{{ route('admin.dashboard') }}">Kembali</a></div>
    </form>
</x-dashboard-layout>
