<x-dashboard-layout title="Akademik mahasiswa">
    <x-workspace.page-heading section="Administrasi akademik" title="Akademik mahasiswa" description="Pilih mahasiswa untuk mengelola semester, mata kuliah, nilai, dan riwayat perubahan." />
    <section class="campus-panel admin-workspace">
        <form method="GET" class="admin-search" role="search"><label for="student-q">Cari nama atau email mahasiswa</label><div><input type="search" id="student-q" name="q" value="{{ $search }}" maxlength="120"><button class="notes-primary-button">Cari</button><a href="{{ route('admin.students.index') }}">Reset</a></div>@error('q')<p role="alert">{{ $message }}</p>@enderror</form>
        <div class="workspace-table-scroll" tabindex="0" role="region" aria-label="Daftar mahasiswa"><table class="workspace-table"><caption>{{ $students->total() }} mahasiswa</caption><thead><tr><th>Nama</th><th>Email</th><th>Semester</th><th>Aksi</th></tr></thead><tbody>@forelse($students as $student)<tr><td>{{ $student->name }}</td><td>{{ $student->email }}</td><td>{{ $student->academic_semesters_count }}</td><td><a href="{{ route('admin.students.show', $student) }}">Kelola akademik</a></td></tr>@empty<tr><td colspan="4">Tidak ada mahasiswa yang cocok.</td></tr>@endforelse</tbody></table></div>
        {{ $students->links('pagination::tailwind') }}
    </section>
</x-dashboard-layout>
