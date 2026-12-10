<x-dashboard-layout title="Penugasan mahasiswa">
    <x-workspace.page-heading section="Administrasi akademik" title="Penugasan mahasiswa" description="Kelola tugas perkuliahan dan pantau progres mahasiswa penerima.">
        <x-slot:actions>@if($ready)<a class="notes-primary-button" href="{{ route('admin.assignments.create') }}">Tambah penugasan</a>@endif</x-slot:actions>
    </x-workspace.page-heading>
    @if(session('status'))<p role="status" class="notes-notice">{{ session('status') }}</p>@endif
    <section class="campus-panel admin-workspace">@if(!$ready)<p role="status">Penugasan menunggu penerapan migration tugas resmi.</p>@else
        <form method="GET" class="admin-search" role="search"><label for="assignment-q">Cari judul tugas</label><div><input id="assignment-q" type="search" name="q" value="{{ $search }}" maxlength="120"><button class="notes-primary-button">Cari</button><a href="{{ route('admin.assignments.index') }}">Reset</a></div></form>
        <div class="admin-record-list">@forelse($tasks as $task)<article><div><h2>{{ $task->title }}</h2><p>{{ $task->user->name }} · {{ $task->deadline?->format('d/m/Y') ?? 'Tanpa deadline' }} · {{ ['todo'=>'Belum dikerjakan','in_progress'=>'Dalam proses','done'=>'Selesai'][$task->status] }}</p></div><a class="academic-secondary-button" href="{{ route('admin.assignments.edit', $task) }}">Edit penugasan</a><form method="POST" action="{{ route('admin.assignments.destroy', $task) }}" x-data @submit="if (!confirm('Hapus penugasan ini dari daftar mahasiswa?')) $event.preventDefault()">@csrf @method('DELETE')<button class="academic-secondary-button">Hapus</button></form></article>@empty<p>Belum ada penugasan yang cocok.</p>@endforelse</div>{{ $tasks->links('pagination::tailwind') }}
    @endif</section>
</x-dashboard-layout>
