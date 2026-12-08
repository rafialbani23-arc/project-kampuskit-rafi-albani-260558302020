<div x-data="{}" @task-delete-requested.window="$wire.deleteTask($event.detail.id)" @task-status-confirmed.window="$wire.synchronize($event.detail.revision)">
    <form class="kanban-filters" role="search" wire:submit="synchronize({{ $revision }})" @input="markFiltersPending($event)" @change="markFiltersPending($event)" x-cloak>
        <div class="kanban-query"><label for="task-search">Cari tugas</label><input id="task-search" name="query" type="search" wire:model.live.debounce.350ms="query" maxlength="255" placeholder="Judul atau deskripsi..." :disabled="pendingId !== null" aria-describedby="task-filter-error"></div>
        <div><label for="task-priority">Prioritas</label><select id="task-priority" name="priority" wire:model.live="priority" :disabled="pendingId !== null"><option value="">Semua prioritas</option><option value="low">Rendah</option><option value="medium">Sedang</option><option value="high">Tinggi</option></select></div>
        <div><label for="task-deadline">Deadline</label><select id="task-deadline" name="deadline" wire:model.live="deadline" :disabled="pendingId !== null"><option value="">Semua deadline</option><option value="overdue">Overdue</option><option value="today">Due Today</option><option value="upcoming">Upcoming</option><option value="none">No Deadline</option><option value="completed">Selesai dengan deadline</option></select></div>
        <div><label for="task-status-filter">Status</label><select id="task-status-filter" name="status" wire:model.live="status" :disabled="pendingId !== null"><option value="">Semua status</option><option value="todo">To-Do</option><option value="in_progress">In Progress</option><option value="done">Done</option></select></div>
        <div class="kanban-filter-actions">
        <button type="submit" class="kanban-reset" :disabled="pendingId !== null" wire:loading.attr="disabled">Cari</button>
        <button type="button" wire:click="resetFilters" @click="resetExpectedFilters()" :disabled="pendingId !== null" class="kanban-reset">Reset filter</button>
        </div>
    </form>
    <p class="kanban-help" role="status" aria-live="polite" x-show="filterBusy" x-cloak>Memperbarui daftar tugas…</p>
    <p class="kanban-result-count" role="status">{{ $matches->count() }} dari {{ $total }} tugas ditampilkan</p>
    @if($matches->isEmpty())<p class="kanban-initial-empty">{{ $total ? 'Tidak ada tugas yang cocok dengan filter ini.' : 'Belum ada tugas. Tambahkan tugas pertamamu untuk memulai.' }}</p>@endif
    @if($errors->any())<div id="task-filter-error" role="alert" class="kanban-error">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@else<span id="task-filter-error"></span>@endif
    <noscript><p class="kanban-notice">Aktifkan JavaScript untuk pencarian, filter, dan drag-and-drop. Tugas tetap dapat dibuka dari daftar berikut.</p><ul class="kanban-fallback-list">@foreach($matches as $task)<li><a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a><span>{{ ['todo' => 'To-Do', 'in_progress' => 'In Progress', 'done' => 'Done'][$task->status] }}</span></li>@endforeach</ul></noscript>
</div>
