<x-dashboard-layout title="Manajemen tugas" :livewire="true">
    <header class="kanban-page-heading">
        <div><p class="workspace-eyebrow">TASK WORKSPACE</p><h1>Rencana menjadi <em>langkah nyata.</em></h1><p>Atur fokus, pindahkan progres, tuntaskan satu per satu.</p></div>
        <a href="{{ route('tasks.create') }}" class="kanban-primary-button"><x-icon name="plus" size="17" />Tambah tugas</a>
    </header>
    @if(session('status'))<p role="status" class="kanban-notice">{{ session('status') }}</p>@endif

    <section x-data="kanban(@js($boardTasks), @js($today), { serverFiltering: true })" aria-label="Kanban tugas"
        @task-deleted.window="confirmDeletedTask($event.detail)"
        @task-filter-results.window="applyServerFilters($event.detail)"
        @task-filter-started.window="filterRequests++"
        @task-filter-settled.window="filterRequests = Math.max(0, filterRequests - 1)"
        @task-filter-failed.window="filterFailure()">
        <div class="kanban-summary" x-cloak>
            <div><span>Total tugas</span><strong x-text="statistics.total"></strong></div>
            <div><span>Selesai</span><strong x-text="statistics.completed"></strong></div>
            <div><span>Dalam proses</span><strong x-text="statistics.in_progress"></strong></div>
            <div><span>Terlambat</span><strong x-text="statistics.overdue"></strong></div>
            <div><span>Penyelesaian</span><strong x-text="statistics.completion_percentage + '%'"></strong></div>
        </div>
        <livewire:task-filters />
        <p class="kanban-help">Ringkasan menghitung seluruh tugasmu. Filter hanya mengubah tampilan board. Deadline menggunakan waktu Asia/Jakarta.</p>
        <p class="kanban-help" id="kanban-instructions">Seret card ke kolom lain, atau gunakan pilihan Status pada card. Tugas terdekat tampil lebih dahulu; tanpa deadline di bagian akhir.</p>
        <p x-cloak x-show="message" x-text="message" role="status" aria-live="polite" class="kanban-notice"></p>
        <p x-cloak x-show="error" x-text="error" role="alert" class="kanban-error"></p>

        <div class="kanban-board" wire:ignore x-cloak :inert="filterBusy" :class="{ 'is-filtering': filterBusy }" aria-describedby="kanban-instructions" :aria-busy="pendingId !== null || filterBusy">
            <template x-for="column in columns" :key="column.status">
                <section class="kanban-column" :class="{ 'is-drop-target': dragOver === column.status, 'is-done-column': column.status === 'done' }"
                    :aria-label="column.label" @dragover.prevent="if (draggedId !== null) dragOver = column.status"
                    @dragleave.self="dragOver = null" @drop="dropTask($event, column.status)">
                    <header class="kanban-column-heading"><h2 x-text="column.label"></h2><span x-text="tasksIn(column.status).length" :aria-label="tasksIn(column.status).length + ' tugas'"></span></header>
                    <div class="kanban-column-tasks">
                        <template x-for="task in tasksIn(column.status)" :key="task.id"><x-tasks.kanban-card /></template>
                        <p class="kanban-column-empty" x-show="tasksIn(column.status).length === 0">Belum ada tugas yang sesuai di kolom ini.</p>
                    </div>
                </section>
            </template>
        </div>

    </section>
</x-dashboard-layout>
