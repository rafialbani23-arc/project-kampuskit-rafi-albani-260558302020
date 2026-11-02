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
<x-dashboard-layout>
    <header class="dashboard-editorial-header">
        <div class="editorial-masthead">
            <p class="workspace-eyebrow">KAMPUSKIT JOURNAL <span aria-hidden="true">/</span> RUANG AKADEMIK</p>
            <div class="editorial-date">
                <time datetime="{{ $today->toDateString() }}">{{ $today->translatedFormat('l, d F Y') }}</time>
            </div>
        </div>
        <div class="editorial-hero-content">
            <div class="editorial-hero-copy">
                <p class="editorial-greeting">{{ $greeting }}, {{ auth()->user()->name }}.</p>
                <h1>Perjalanan akademik,<br><em>tertata dengan indah.</em></h1>
                <p class="editorial-subtitle">Ruang tenang untuk rencana, pengetahuan, dan langkah berikutnya.</p>
            </div>
            <svg class="editorial-hero-art" width="150" height="146" viewBox="0 0 150 146" fill="none" aria-hidden="true">
                <circle cx="78" cy="73" r="54" stroke="var(--ws-border)" />
                <path d="M36 120V57a39 39 0 0 1 78 0v63" stroke="var(--ws-gold)" stroke-width="1.5" />
                <path d="M49 120V59a26 26 0 0 1 52 0v61M62 120V60a13 13 0 0 1 26 0v60" stroke="var(--ws-burgundy)" opacity=".55" />
                <path d="M21 120h109M78 12v12M17 73h12M127 73h12" stroke="var(--ws-border)" />
                <circle cx="114" cy="34" r="5" fill="var(--ws-gold)" />
                <path d="M71 103h14" stroke="var(--ws-forest)" stroke-width="2" />
            </svg>
        </div>
    </header>

    <section aria-label="Ringkasan akademik" class="dashboard-stats-grid">
        <x-dashboard.stat label="Total Tugas" icon="tasks" tone="neutral" :value="$taskStatistics['total'] ?: null" metadata="Semua tugas akademikmu" />
        <x-dashboard.stat label="Tugas Selesai" icon="check" tone="forest" :value="$taskStatistics['total'] ? $taskStatistics['completed'] : null" metadata="Langkah yang telah dituntaskan" />
        <x-dashboard.stat label="Deadline Mendekat" icon="clock" tone="burgundy" :value="$taskStatistics['total'] ? $taskStatistics['upcoming'] : null" metadata="Belum selesai, 7 hari termasuk hari ini" />
        <x-dashboard.stat label="Jadwal Hari Ini" icon="calendar" tone="gold" metadata="Agenda kuliah dan kegiatan" />
    </section>
    <p class="stats-disclaimer"><span aria-hidden="true"></span>Statistik tugas berasal dari data pribadimu. Informasi jadwal kuliah belum tersedia.</p>

    <div class="dashboard-content-grid">
        <div class="dashboard-primary">
            <x-dashboard.card class="task-feature" title="Ringkasan tugas" eyebrow="01 / FOKUS" subtitle="Prioritas penting, dalam pandangan yang jernih." icon="tasks">
                @if($recentTasks->isEmpty())
                    <x-dashboard.empty-state icon="tasks" title="Belum ada tugas. Banyak kemungkinan."
                        description="Buat tugas pertamamu dan mulai menata prioritas." />
                @else
                    <ul class="dashboard-task-list">
                        @foreach($recentTasks as $task)
                            <li><a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a><span>{{ ['todo' => 'To-Do', 'in_progress' => 'In Progress', 'done' => 'Done'][$task->status] }} · {{ $task->deadline?->format('d/m/Y') ?? 'Tanpa deadline' }}</span></li>
                        @endforeach
                    </ul>
                @endif
                <div class="card-bottom-note"><span>Manajemen Tugas & Jadwal</span><a href="{{ route('tasks.index') }}" class="dashboard-task-link">Buka Kanban &rarr;</a></div>
            </x-dashboard.card>

            <x-dashboard.card class="schedule-panel" title="Jadwal mendatang" eyebrow="02 / RENCANA" icon="calendar">
                <div class="schedule-empty">
                    <div class="schedule-date" aria-hidden="true"><span>{{ $today->translatedFormat('M') }}</span><span>{{ $today->format('d') }}</span></div>
                    <div><h3>Harimu, dengan lebih terarah.</h3><p>Belum ada jadwal untuk ditampilkan. Agenda kuliah akan hadir di sini.</p><span class="text-coming-soon">Pengingat Jadwal · Segera Hadir</span></div>
                </div>
            </x-dashboard.card>

            <x-dashboard.card class="productivity-panel" title="Progres produktivitas" eyebrow="03 / PERKEMBANGAN" icon="activity">
                <div class="productivity-empty">
                    <div class="progress-orbit" role="{{ $taskStatistics['total'] ? 'progressbar' : 'img' }}" aria-label="{{ $taskStatistics['total'] ? 'Penyelesaian tugas' : 'Progress belum tersedia' }}"
                        @if($taskStatistics['total']) aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $taskStatistics['completion_percentage'] }}" @endif>
                        <span>{{ $taskStatistics['total'] ? $taskStatistics['completion_percentage'].'%' : '—' }}</span>
                    </div>
                    <div><h3>Setiap langkah kecil berarti.</h3>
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
            <x-dashboard.card class="activity-panel" title="Aktivitas terbaru" icon="clock">
                <div class="activity-empty"><span class="activity-line" aria-hidden="true"></span><div><h3>Awal yang baru.</h3><p>Belum ada aktivitas akademik. Jejak perjalananmu akan hadir di sini.</p></div></div>
            </x-dashboard.card>

            <x-dashboard.card class="quick-action-panel" title="Aksi cepat" subtitle="Lebih sedikit langkah. Lebih banyak ruang." icon="plus">
                <div class="shortcut-list">
                    <x-dashboard.shortcut label="Tambah tugas" icon="tasks" :href="route('tasks.create')" description="Mulai prioritas berikutnya" />
                    <x-dashboard.shortcut label="Tulis catatan" icon="book" />
                    <x-dashboard.shortcut label="Atur jadwal" icon="calendar" />
                </div>
            </x-dashboard.card>

            <x-dashboard.card class="academic-panel" title="Pintasan akademik" icon="book">
                <div class="shortcut-list academic-shortcuts">
                    <x-dashboard.shortcut label="Kalkulator IPK" description="Rencanakan target nilaimu" icon="calculator" />
                    <x-dashboard.shortcut label="Catatan kuliah" description="Pengetahuan, lebih tertata" icon="book" />
                    <x-dashboard.shortcut label="Magang & beasiswa" description="Temukan langkah berikutnya" icon="briefcase" />
                </div>
            </x-dashboard.card>
            <p class="workspace-closing-note">Satu hal pada satu waktu.<br><span>Kamu sedang membangun sesuatu yang berarti.</span></p>
        </div>
    </div>
</x-dashboard-layout>
