@php
    $today = now('Asia/Jakarta')->locale('id');
    $hour = $today->hour;
    $greeting = match (true) {
        $hour < 11 => 'Selamat pagi',
        $hour < 15 => 'Selamat siang',
        $hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
@endphp
<x-dashboard-layout :livewire="true">
    <header class="dashboard-editorial-header">
        <div class="editorial-masthead">
            <p class="workspace-eyebrow">RINGKASAN <span aria-hidden="true">/</span> KULIAH HARI INI</p>
            <div class="editorial-date">
                <time datetime="{{ $today->toDateString() }}">{{ $today->translatedFormat('l, d F Y') }}</time>
            </div>
        </div>
        <div class="editorial-hero-content">
            <div class="editorial-hero-copy">
                <p class="editorial-greeting">{{ $greeting }}, {{ auth()->user()->name }}.</p>
                <h1>Ringkasan kuliahmu.</h1>
                <p class="editorial-subtitle">Pantau tugas dan lanjutkan pekerjaan yang perlu diselesaikan.</p>
            </div>
            <x-workspace.sky class="workspace-sky--dashboard" />
        </div>
    </header>

    <section aria-label="Ringkasan akademik" class="dashboard-stats-grid">
        <x-dashboard.stat label="Total Tugas" icon="tasks" tone="neutral" :value="$taskStatistics['total'] ?: null" metadata="Semua tugas akademikmu" />
        <x-dashboard.stat label="Tugas Selesai" icon="check" tone="forest" :value="$taskStatistics['total'] ? $taskStatistics['completed'] : null" metadata="Tugas yang sudah kamu selesaikan" />
        <x-dashboard.stat label="Deadline Mendekat" icon="clock" tone="burgundy" :value="$taskStatistics['total'] ? $taskStatistics['upcoming'] : null" metadata="Belum selesai, 7 hari termasuk hari ini" />
        <x-dashboard.stat label="Jadwal Hari Ini" icon="calendar" tone="gold" :value="$todayScheduleCount" metadata="Kelas terjadwal hari ini" />
    </section>
    <p class="stats-disclaimer"><span aria-hidden="true"></span>Ringkasan tugas dan jadwal milikmu · Waktu Asia/Jakarta.</p>

    <div class="dashboard-content-grid">
        <div class="dashboard-primary">
            <x-dashboard.card class="task-feature" title="Tugas terdekat" eyebrow="01 / FOKUS" subtitle="Tugas belum selesai, diurutkan berdasarkan deadline." icon="tasks">
                @if($pendingTasks->isEmpty())
                    <x-dashboard.empty-state icon="tasks" :title="$taskStatistics['total'] ? 'Semua tugas sudah selesai.' : 'Belum ada tugas.'" description="Tambahkan tugas saat ada pekerjaan baru." />
                @else
                    <ul class="dashboard-task-list dashboard-deadline-list">
                        @foreach($pendingTasks as $task)
                            <li>
                                <div><a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a><span>{{ $task->status === 'in_progress' ? 'Dalam proses' : 'Belum dikerjakan' }}</span></div>
                                <div class="dashboard-deadline" @if($task->deadline && $task->deadline->toDateString() < $today->toDateString()) data-overdue="true" @endif>
                                    @if($task->deadline)<time datetime="{{ $task->deadline->toDateString() }}">{{ $task->deadline->format('d/m/Y') }}</time><small>{{ $task->deadline->toDateString() < $today->toDateString() ? 'Terlambat' : ($task->deadline->toDateString() === $today->toDateString() ? 'Hari ini' : 'Deadline') }}</small>@else<span>Tanpa deadline</span>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="card-bottom-note"><span>Manajemen Tugas & Jadwal</span><a href="{{ route('tasks.index') }}" class="dashboard-task-link">Buka Kanban &rarr;</a></div>
            </x-dashboard.card>

            <x-dashboard.card class="schedule-panel" title="Jadwal hari ini" eyebrow="02 / RENCANA" icon="calendar">
                @if($todayScheduleCount)
                    <div class="dashboard-class-highlight">
                        @if($currentClass)<span class="workspace-eyebrow">SEDANG BERLANGSUNG</span><h3>{{ $currentClass->course_name }}</h3><p>{{ substr($currentClass->start_time, 0, 5) }}–{{ substr($currentClass->end_time, 0, 5) }} WIB</p>
                        @elseif($nextClass)<span class="workspace-eyebrow">KELAS BERIKUTNYA</span><h3>{{ $nextClass->course_name }}</h3><p>{{ substr($nextClass->start_time, 0, 5) }}–{{ substr($nextClass->end_time, 0, 5) }} WIB</p>
                        @else<h3>Kelas hari ini sudah selesai.</h3><p>Lihat agenda berikutnya di jadwal mingguan.</p>@endif
                    </div>
                    <ul class="dashboard-agenda-list">
                        @foreach($todaySchedules as $schedule)
                            <li><time>{{ substr($schedule->start_time, 0, 5) }}<small>{{ substr($schedule->end_time, 0, 5) }}</small></time><div><a href="{{ route('schedules.show', $schedule) }}">{{ $schedule->course_name }}</a><p>{{ $schedule->room ?: 'Ruangan belum ditentukan' }}</p></div><span class="dashboard-class-state">{{ $currentClass?->id === $schedule->id ? 'Berlangsung' : ($nextClass?->id === $schedule->id ? 'Berikutnya' : ($schedule->end_time <= $agendaClock['time'] ? 'Selesai' : 'Terjadwal')) }}</span></li>
                        @endforeach
                    </ul>
                    @if($remainingSchedules)<p class="dashboard-agenda-more">{{ $remainingSchedules }} kelas lainnya ada di jadwal mingguan.</p>@endif
                @else
                    <x-dashboard.empty-state icon="calendar" title="Tidak ada kelas hari ini." description="Jadwal mingguan tetap bisa dibuka kapan saja." />
                @endif
                <div class="card-bottom-note"><span>{{ $today->translatedFormat('l, d F Y') }}</span><a href="{{ route('schedules.index') }}" class="dashboard-task-link">Buka jadwal &rarr;</a></div>
            </x-dashboard.card>

            <x-dashboard.card class="productivity-panel" title="Progres produktivitas" eyebrow="03 / PERKEMBANGAN" icon="activity">
                <div class="productivity-empty">
                    <div class="progress-orbit" role="{{ $taskStatistics['total'] ? 'progressbar' : 'img' }}" aria-label="{{ $taskStatistics['total'] ? 'Penyelesaian tugas' : 'Progress belum tersedia' }}"
                        @if($taskStatistics['total']) aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $taskStatistics['completion_percentage'] }}" @endif>
                        <span>{{ $taskStatistics['total'] ? $taskStatistics['completion_percentage'].'%' : '—' }}</span>
                    </div>
                    <div><h3>Penyelesaian tugas</h3>
                        @if($taskStatistics['total'])
                            <p>{{ $taskStatistics['completed'] }} dari {{ $taskStatistics['total'] }} tugas selesai.</p><span class="progress-caption">{{ $taskStatistics['in_progress'] }} dalam proses · {{ $taskStatistics['overdue'] }} terlambat</span>
                        @else
                            <p>Belum ada data. Progres akan dihitung dari tugas yang kamu tuntaskan.</p><span class="progress-caption">Belum ada progress</span>
                        @endif
                    </div>
                </div>
            </x-dashboard.card>
        </div>

        <div class="dashboard-secondary">
            <livewire:active-users />
            <x-dashboard.card class="activity-panel" title="Aktivitas terbaru" icon="clock">
                <div class="activity-empty"><span class="activity-line" aria-hidden="true"></span><div><h3>Riwayat belum ditampilkan.</h3><p>Lihat perubahan terakhir langsung di halaman tugas, jadwal, atau catatan.</p></div></div>
            </x-dashboard.card>

            <x-dashboard.card class="quick-action-panel" title="Aksi cepat" subtitle="Langsung ke pekerjaan berikutnya." icon="plus">
                <div class="shortcut-list">
                    @can('create', \App\Models\Task::class)<x-dashboard.shortcut label="Tambah tugas" icon="tasks" :href="route('tasks.create')" description="Catat tugas baru" />@endcan
                    <x-dashboard.shortcut label="Tulis catatan" icon="book" :href="route('notes.create')" description="Simpan materi kuliah" />
                    @can('create', \App\Models\Schedule::class)<x-dashboard.shortcut label="Atur jadwal" icon="calendar" :href="route('schedules.create')" description="Tambahkan kelas" />@endcan
                </div>
            </x-dashboard.card>

            <x-dashboard.card class="academic-panel" title="Pintasan akademik" icon="book">
                <div class="shortcut-list academic-shortcuts">
                    <x-dashboard.shortcut label="Kalkulator IPK" :href="route('academic.semesters.index')" description="Lihat semester dan perhitungan IPK" icon="calculator" />
                    <x-dashboard.shortcut label="Catatan kuliah" :href="route('notes.index')" description="Buka koleksi catatan" icon="book" />
                    <x-dashboard.shortcut label="Magang & beasiswa" :href="route('campus.opportunities')" description="Buka katalog peluang" icon="briefcase" />
                </div>
            </x-dashboard.card>
            <p class="workspace-closing-note">KampusKit <span>· Ruang mahasiswa</span></p>
        </div>
    </div>
</x-dashboard-layout>
