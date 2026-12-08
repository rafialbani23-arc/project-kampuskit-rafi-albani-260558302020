<x-editor.layout :livewire="true" title="Detail Tugas" description="Lihat kembali detailnya, tentukan langkah berikutnya, dan lanjutkan dengan fokus." :back="route('tasks.index')" section="Manajemen Tugas" eyebrow="ONE TASK, ONE STEP FORWARD">
    <article class="task-detail-card" aria-labelledby="task-detail-title">
        <header class="task-detail-heading"><p class="workspace-eyebrow">DETAIL TUGAS</p><h2 id="task-detail-title">{{ $task->title }}</h2></header>
        <div class="task-detail-grid">
            <section class="task-detail-description" aria-labelledby="task-description-heading"><div class="task-detail-section-heading"><x-icon name="book" size="18" /><h3 id="task-description-heading">Deskripsi tugas</h3></div>
                @if(filled($task->description))
                    <p class="task-detail-content">{{ $task->description }}</p>
                @else
                    <div class="task-detail-empty"><p>Belum ada deskripsi.</p><span>{{ $task->is_official ? 'Deskripsi belum dilengkapi admin.' : 'Tambahkan detail melalui Edit tugas saat kamu membutuhkannya.' }}</span></div>
                @endif
            </section>
            <aside class="task-detail-overview" aria-labelledby="task-overview-heading"><p class="workspace-eyebrow">RINGKASAN</p><h3 id="task-overview-heading">Ringkasan tugas</h3><x-tasks.metadata :task="$task" /></aside>
        </div>
        @if($task->is_official)
            <footer class="task-detail-actions"><p>Tugas kampus. Isi dan deadline dikelola admin. Perbarui progres melalui Kanban.</p><a href="{{ route('tasks.index') }}" class="academic-secondary-button">Kembali ke daftar tugas</a></footer>
        @else
            <x-editor.detail-actions resource="tasks" :record-id="$task->id" :edit="route('tasks.edit', $task)" :back="route('tasks.index')" :destroy="route('tasks.destroy', $task)" edit-label="Edit tugas" delete-label="Hapus tugas" back-label="Kembali ke daftar tugas" confirmation="Hapus tugas ini secara permanen?" />
        @endif
    </article>
</x-editor.layout>
