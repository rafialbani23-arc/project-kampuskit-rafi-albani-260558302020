<x-dashboard-layout title="Panel admin">
    <x-workspace.page-heading section="Administrasi" title="Panel admin" description="Kelola akun, rekam akademik, penugasan, dan katalog kampus.">
        <x-slot:actions><a class="notes-primary-button" href="{{ route('admin.students.index') }}">Kelola akademik mahasiswa</a></x-slot:actions>
    </x-workspace.page-heading>
    <section class="admin-statistics" aria-label="Ringkasan akun">
        <div><span>Total akun</span><strong>{{ $totalAccounts }}</strong></div>
        <div><span>Administrator</span><strong>{{ $totalAdmins }}</strong></div>
        <div><span>Mahasiswa</span><strong>{{ $totalStudents }}</strong></div>
    <div><span>Semester tercatat</span><strong>{{ $totalSemesters }}</strong></div><div><span>Mata kuliah</span><strong>{{ $totalCourses }}</strong></div></section>
    <section class="campus-panel">
        <h2>Akun pengguna</h2>
        <p class="campus-meta">Pilih Kelola akses untuk mengatur peran akun. Data akademik mahasiswa tersedia di menu Akademik mahasiswa.</p>
        <form class="admin-search" method="GET" action="{{ route('admin.dashboard') }}" role="search">
            <label for="admin-q">Cari nama atau email</label>
            <div><input id="admin-q" type="search" name="q" value="{{ $search }}" maxlength="120" placeholder="Nama atau email pengguna"><button class="notes-primary-button">Cari</button>@if($search !== '')<a href="{{ route('admin.dashboard') }}">Reset</a>@endif</div>
            @error('q')<p role="alert">{{ $message }}</p>@enderror
        </form>
        <div class="workspace-table-scroll" role="region" tabindex="0" aria-label="Daftar akun, dapat digeser pada layar kecil">
            <table class="workspace-table"><caption>{{ $accounts->total() }} akun ditemukan</caption><thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran</th><th scope="col">Terdaftar</th><th scope="col">Aksi</th></tr></thead>
                <tbody>@forelse($accounts as $account)<tr><td>{{ $account->name }}</td><td>{{ $account->email }}</td><td><span class="admin-role">{{ \App\Models\User::ROLE_LABELS[$account->role] ?? $account->role }}</span></td><td>{{ $account->created_at->timezone('Asia/Jakarta')->format('d/m/Y') }}</td><td><a href="{{ route('admin.users.edit', $account) }}">Kelola akses</a></td></tr>@empty<tr><td colspan="5">Tidak ada akun yang cocok.</td></tr>@endforelse</tbody>
            </table>
        </div>
        {{ $accounts->links('pagination::tailwind') }}
    </section>
</x-dashboard-layout>
