<x-editor.layout :livewire="true" title="Detail Jadwal Kuliah" description="Informasi kelas dan waktu kuliahmu, tersusun dalam satu ruang yang mudah dibaca." :back="route('schedules.index')" section="Jadwal Kuliah" eyebrow="YOUR WEEKLY RHYTHM">
    <article class="task-detail-card schedule-detail-card" aria-labelledby="schedule-detail-title">
        <header class="task-detail-heading"><p class="workspace-eyebrow">MAKE ROOM FOR LEARNING</p><h2 id="schedule-detail-title">{{ $schedule->course_name }}</h2></header>
        <div class="task-detail-grid">
            <section class="task-detail-description" aria-labelledby="schedule-notes-heading"><div class="task-detail-section-heading"><x-icon name="book" size="18" /><h3 id="schedule-notes-heading">Catatan perkuliahan</h3></div>
                @if(filled($schedule->notes))
                    <p class="task-detail-content">{{ $schedule->notes }}</p>
                @else
                    <div class="task-detail-empty"><p>Belum ada catatan.</p><span>Tambahkan informasi kelas atau persiapan kuliah melalui Edit jadwal.</span></div>
                @endif
            </section>
            <aside class="task-detail-overview" aria-labelledby="schedule-overview-heading"><p class="workspace-eyebrow">AT A GLANCE</p><h3 id="schedule-overview-heading">Informasi kelas</h3><x-schedules.metadata :schedule="$schedule" /></aside>
        </div>
        <x-editor.detail-actions resource="schedules" :record-id="$schedule->id" :edit="route('schedules.edit', $schedule)" :back="route('schedules.index')" :destroy="route('schedules.destroy', $schedule)" edit-label="Edit jadwal" delete-label="Hapus jadwal" back-label="Kembali ke daftar jadwal" confirmation="Hapus jadwal ini secara permanen?" />
    </article>
</x-editor.layout>
