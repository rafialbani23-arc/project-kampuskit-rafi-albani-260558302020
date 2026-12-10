<article class="kanban-task-card" :class="{ 'is-saving': pendingId === task.id, 'is-complete': task.status === 'done' }"
    :data-task-id="task.id" :draggable="pendingId === null && !filterBusy" @dragstart.stop="startDrag($event, task.id)" @dragend="endDrag()">
    <div class="kanban-task-topline">
        <span class="kanban-priority" :class="'priority-' + task.priority" x-text="'Prioritas ' + priorityLabel(task.priority)"></span>
        <span data-drag-handle class="kanban-drag-handle" aria-hidden="true" title="Seret untuk memindahkan"><x-icon name="grip" size="16" /></span>
    </div>
    <h3><a :href="task.show_url" x-text="task.title"></a></h3>
    <p class="kanban-task-description" x-text="task.description ? task.description.slice(0, 150) + (task.description.length > 150 ? '…' : '') : 'Belum ada deskripsi.'"></p>
    <div class="kanban-task-deadline"><time :datetime="task.deadline || null" x-text="formatDeadline(task.deadline)"></time><span :class="'deadline-' + deadlineState(task)" x-text="deadlineLabel(task)"></span></div>
    <div class="kanban-task-status"><label :for="'task-status-' + task.id">Status<span class="sr-only" x-text="' untuk ' + task.title"></span></label><select :id="'task-status-' + task.id" :value="task.status" @change="changeStatus($event, task)" :disabled="pendingId !== null || filterBusy"><option value="todo">To-Do</option><option value="in_progress">In Progress</option><option value="done">Done</option></select></div>
    <footer class="kanban-task-actions">
        <a :href="task.show_url" class="kanban-detail" :aria-label="'Detail tugas ' + task.title">Detail</a>
        <span x-show="task.is_official" class="kanban-saving">Tugas kampus</span>
        <a x-show="!task.is_official" :href="task.edit_url" :aria-label="'Edit tugas ' + task.title">Edit</a>
        <form x-show="!task.is_official" method="POST" :action="task.destroy_url" @submit="if (pendingId !== null || filterBusy || !confirm('Hapus tugas ini secara permanen?')) { $event.preventDefault(); } else if (serverFiltering) { $event.preventDefault(); $dispatch('task-delete-requested', { id: task.id }); }">
            @csrf
            @method('DELETE')
            <button type="submit" :disabled="pendingId !== null || filterBusy" :aria-label="'Hapus tugas ' + task.title">Hapus</button>
        </form>
        <span x-show="pendingId === task.id" class="kanban-saving">Menyimpan…</span>
    </footer>
</article>
