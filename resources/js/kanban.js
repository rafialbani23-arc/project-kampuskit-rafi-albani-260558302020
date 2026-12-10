export const columns = [
    { status: 'todo', label: 'To-Do' },
    { status: 'in_progress', label: 'In Progress' },
    { status: 'done', label: 'Done' },
];

export function sortTasks(tasks) {
    return [...tasks].sort((a, b) => {
        if (a.deadline === b.deadline) return a.id - b.id;
        if (!a.deadline) return 1;
        if (!b.deadline) return -1;
        return a.deadline.localeCompare(b.deadline);
    });
}

export function deadlineState(task, today) {
    if (!task.deadline) return 'none';
    if (task.status === 'done') return 'completed';
    if (task.deadline < today) return 'overdue';
    return task.deadline === today ? 'today' : 'upcoming';
}

export function filterTasks(tasks, filters, today) {
    const query = (filters.query ?? '').trim().toLocaleLowerCase('id');
    return sortTasks(tasks).filter((task) => (
        (!query || `${task.title}\n${task.description ?? ''}`.toLocaleLowerCase('id').includes(query))
        && (!filters.priority || task.priority === filters.priority)
        && (!filters.status || task.status === filters.status)
        && (!filters.deadline || deadlineState(task, today) === filters.deadline)
    ));
}

export function taskStatistics(tasks, today) {
    const completed = tasks.filter((task) => task.status === 'done').length;
    return {
        total: tasks.length,
        completed,
        in_progress: tasks.filter((task) => task.status === 'in_progress').length,
        overdue: tasks.filter((task) => deadlineState(task, today) === 'overdue').length,
        completion_percentage: tasks.length ? Math.round(completed / tasks.length * 100) : 0,
    };
}

export function kanban(initialTasks, today, options = {}) {
    return {
        tasks: sortTasks(initialTasks),
        today,
        columns,
        serverFiltering: options.serverFiltering ?? false,
        serverIds: initialTasks.map(task => task.id),
        serverRevision: 0,
        expectedFilters: { query: '', status: '', priority: '', deadline: '' },
        filterRequests: 0,
        filterDirty: false,
        get filterBusy() { return this.serverFiltering && (this.filterDirty || this.filterRequests > 0); },
        markFiltersPending(event) {
            if (!this.serverFiltering) return;
            if (['query', 'status', 'priority', 'deadline'].includes(event.target.name)) {
                this.expectedFilters = { ...this.expectedFilters, [event.target.name]: event.target.value };
                this.filterDirty = true;
                this.endDrag();
            }
        },
        resetExpectedFilters() {
            this.expectedFilters = { query: '', status: '', priority: '', deadline: '' };
            this.filterDirty = true;
        },
        applyServerFilters(payload) {
            if (!this.serverFiltering || payload.revision !== this.serverRevision || !Array.isArray(payload.ids)
                || !payload.ids.every(Number.isInteger) || !payload.filters
                || Object.entries(this.expectedFilters).some(([key, value]) => payload.filters[key] !== value)) return;
            this.serverIds = payload.ids;
            this.error = '';
            this.filterDirty = false;
            if (/^\d{4}-\d{2}-\d{2}$/.test(payload.today)) this.today = payload.today;
        },
        confirmDeletedTask(payload) {
            if (!Number.isInteger(payload.id) || !Number.isInteger(payload.revision) || payload.revision <= this.serverRevision) return;
            this.tasks = this.tasks.filter(task => task.id !== payload.id);
            this.serverIds = this.serverIds.filter(id => id !== payload.id);
            this.serverRevision = payload.revision;
            this.message = 'Tugas berhasil dihapus.';
        },
        filterFailure() {
            this.filterDirty = false;
            this.error = 'Daftar belum dapat diperbarui. Periksa koneksi, lalu gunakan Muat ulang filter atau muat ulang halaman.';
        },
        query: '',
        priority: '',
        deadline: '',
        status: '',
        draggedId: null,
        dragOver: null,
        pendingId: null,
        message: '',
        error: '',
        get filteredTasks() {
            return this.serverFiltering ? sortTasks(this.tasks.filter(task => this.serverIds.includes(task.id))) : filterTasks(this.tasks, this, this.today);
        },
        get statistics() {
            return taskStatistics(this.tasks, this.today);
        },
        tasksIn(status) {
            return this.filteredTasks.filter((task) => task.status === status);
        },
        resetFilters() {
            this.query = ''; this.priority = ''; this.deadline = ''; this.status = '';
        },
        deadlineState(task) {
            return deadlineState(task, this.today);
        },
        deadlineLabel(task) {
            return { overdue: 'Overdue', today: 'Due Today', upcoming: 'Upcoming', none: 'No Deadline', completed: 'Selesai' }[this.deadlineState(task)];
        },
        priorityLabel(priority) {
            return { low: 'Rendah', medium: 'Sedang', high: 'Tinggi' }[priority];
        },
        statusLabel(status) {
            return columns.find((column) => column.status === status)?.label ?? status;
        },
        formatDeadline(value) {
            if (!value) return 'Tanpa deadline';
            // A date-only value is formatted in Jakarta, never in the browser's local timezone.
            return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' })
                .format(new Date(`${value}T00:00:00+07:00`));
        },
        startDrag(event, id) {
            if (this.filterBusy || this.pendingId !== null || (event.target.closest('a,select,button') && !event.target.closest('[data-drag-handle]'))) {
                event.preventDefault();
                return;
            }
            this.draggedId = id;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', String(id));
        },
        endDrag() {
            this.draggedId = null;
            this.dragOver = null;
        },
        dropTask(event, status) {
            event.preventDefault();
            const id = this.draggedId;
            this.endDrag();
            if (id === null) return;
            return this.moveTask(id, status);
        },
        async changeStatus(event, task) {
            const status = event.target.value;
            // Keep the select and card at their confirmed status until the server responds.
            event.target.value = task.status;
            await this.moveTask(task.id, status);
            if (this.$nextTick) this.$nextTick(() => document.getElementById(`task-status-${task.id}`)?.focus());
        },
        async moveTask(id, status) {
            const task = this.tasks.find((item) => item.id === id);
            if (!task || this.filterBusy || this.pendingId !== null || task.status === status || !columns.some((column) => column.status === status)) return;

            this.pendingId = id;
            this.error = ''; this.message = 'Menyimpan perubahan status…';
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), options.timeout ?? 15000);
            try {
                const token = options.csrfToken ?? document.querySelector('meta[name="csrf-token"]')?.content;
                if (!token) throw new Error('Sesi tidak tersedia. Muat ulang halaman dan coba lagi.');
                const response = await (options.fetcher ?? fetch)(task.status_url, {
                    method: 'PATCH', credentials: 'same-origin', signal: controller.signal,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ status }),
                });
                if (!response.ok) {
                    const failures = {
                        401: 'Sesi berakhir. Silakan login kembali.',
                        419: 'Sesi kedaluwarsa. Muat ulang halaman sebelum mencoba lagi.',
                        403: 'Kamu tidak memiliki akses untuk mengubah tugas ini.',
                        404: 'Tugas tidak ditemukan atau tidak dapat diakses.',
                        422: 'Status tidak valid. Muat ulang halaman dan coba lagi.',
                    };
                    throw new Error(failures[response.status] ?? 'Status gagal disimpan. Silakan coba lagi.');
                }
                const result = await response.json();
                const updated = result?.data?.task;
                if (updated?.id !== id || updated.status !== status) throw new Error('Konfirmasi server tidak valid. Muat ulang halaman untuk memeriksa status.');
                // Update only after a valid server confirmation; failed requests never move the card.
                this.tasks = sortTasks(this.tasks.map((item) => item.id === id ? { ...item, status: updated.status } : item));
                if (/^\d{4}-\d{2}-\d{2}$/.test(result.meta?.today)) this.today = result.meta.today;
                if (this.serverFiltering) {
                    this.serverRevision++;
                    this.filterDirty = true;
                    const notify = options.notifyStatusSaved ?? (revision => window.dispatchEvent(new CustomEvent('task-status-confirmed', { detail: { revision } })));
                    notify(this.serverRevision);
                }
                this.message = `Status “${task.title}” diperbarui ke ${this.statusLabel(status)}.`;
            } catch (error) {
                this.message = '';
                this.error = error.name === 'AbortError'
                    ? 'Server belum merespons. Card tetap di posisi semula; muat ulang untuk memastikan status terbaru.'
                    : error instanceof SyntaxError ? 'Konfirmasi server tidak valid. Muat ulang halaman untuk memeriksa status.' : error instanceof TypeError ? 'Koneksi terputus. Card tetap di posisi semula; coba lagi atau muat ulang.' : error.message;
            } finally {
                clearTimeout(timeout);
                this.pendingId = null;
            }
        },
    };
}
