@props(['schedule'])
<dl class="task-detail-metadata schedule-detail-metadata">
    <div><dt>Hari kuliah</dt><dd><span class="task-detail-badge status-done"><x-icon name="calendar" size="14" />{{ \App\Models\Schedule::DAYS[$schedule->day_of_week] }}</span></dd></div>
    <div class="schedule-detail-time"><dt><x-icon name="clock" size="15" />Waktu kuliah</dt><dd><time datetime="{{ substr($schedule->start_time, 0, 5) }}" aria-label="Waktu mulai {{ substr($schedule->start_time, 0, 5) }} WIB">{{ substr($schedule->start_time, 0, 5) }}</time><span aria-hidden="true">–</span><span class="sr-only"> sampai </span><time datetime="{{ substr($schedule->end_time, 0, 5) }}" aria-label="Waktu selesai {{ substr($schedule->end_time, 0, 5) }} WIB">{{ substr($schedule->end_time, 0, 5) }}</time><span class="schedule-detail-zone">WIB (Asia/Jakarta)</span></dd></div>
    <div><dt>Ruangan</dt><dd>{{ filled($schedule->room) ? $schedule->room : 'Belum ditentukan' }}</dd></div>
    <div><dt>Dosen</dt><dd>{{ filled($schedule->lecturer) ? $schedule->lecturer : 'Belum ditentukan' }}</dd></div>
</dl>
