
    <section x-data="weeklySchedule(@js($scheduleItems), @js($clock), { getFilters: () => $wire.filters })" aria-label="Jadwal kuliah mingguan" @schedule-workspace-refreshed.window="items = $event.detail.items">
        <header class="weekly-page-heading">
            <div><p class="workspace-eyebrow">JADWAL KULIAH</p><h1>Jadwal satu pekan</h1><p>Lihat waktu, ruang, dan dosen untuk setiap kelas.</p></div>
            @can('create', \App\Models\Schedule::class)<a href="{{ route('schedules.create') }}" class="weekly-primary-button kk-add-button">Tambah jadwal</a>@else<p class="campus-meta">Jadwal baru ditambahkan oleh admin.</p>@endcan
        </header>
        @if(session('status'))<p role="status" class="weekly-notice">{{ session('status') }}</p>@endif

        <section aria-label="Ringkasan jadwal mingguan" class="weekly-summary">
            <div><p>Total kelas mingguan</p><strong x-text="summary.total">{{ $weeklySummary['total'] }}</strong><span>Kelas dalam satu pekan</span></div>
            <div><p>Hari aktif</p><strong x-text="summary.active_days">{{ $weeklySummary['active_days'] }}</strong><span>Dari Senin sampai Minggu</span></div>
            <div><p>Durasi mingguan</p><strong class="weekly-duration" x-text="formatDuration(summary.duration_minutes)">@php($duration = $weeklySummary['duration_minutes']){{ intdiv($duration, 60) ? intdiv($duration, 60).' jam' : '' }}{{ $duration % 60 ? ' '.($duration % 60).' menit' : ($duration ? '' : '0 menit') }}</strong><span>Akumulasi waktu kelas</span></div>
            <div><p>Kelas hari ini</p><strong x-text="summary.today_count">{{ $weeklySummary['today_count'] }}</strong><span>Menurut waktu Asia/Jakarta</span></div>
        </section>

        <x-schedules.today-panel :schedules="$schedules" :clock="$clock" :today-schedules="$todaySchedules" :current-class="$currentClass" :next-class="$nextClass" />

        <section aria-labelledby="weekly-grid-heading" class="weekly-timetable">
            <header class="weekly-timetable-heading"><div><p class="workspace-eyebrow">PEKAN INI</p><h2 id="weekly-grid-heading">Jadwal satu pekan</h2></div><p>Jadwal berulang · WIB</p></header>
            <form class="weekly-filters" role="search" wire:submit="applySearch" x-cloak>
                <div class="weekly-search"><label for="schedule-search">Cari mata kuliah</label><div><x-icon name="search" size="16" /><input id="schedule-search" type="search" wire:model.live.debounce.350ms="filters.q" maxlength="255" placeholder="Nama mata kuliah..." autocomplete="off"></div></div>
                <div><label for="schedule-day">Hari kuliah</label><select id="schedule-day" wire:model.live="filters.day"><option value="">Semua hari</option>@foreach($days as $number => $name)<option value="{{ $number }}">{{ $name }}</option>@endforeach</select></div>
                <button type="submit" class="weekly-reset" wire:loading.attr="disabled" wire:target="applySearch">Cari</button>
                <button type="button" @click="resetFilters()" wire:click="resetFilters" class="weekly-reset">Reset filter</button>
            </form>
            <p class="weekly-filter-note">Pencarian dan filter hanya mengubah tampilan pekan. Panel hari ini dan ringkasan tetap mencakup seluruh jadwalmu.</p>
            <p class="weekly-results" role="status" aria-live="polite" x-cloak x-text="filteredSchedules.length + ' dari ' + items.length + ' kelas ditampilkan'"></p>
            @if($schedules->isEmpty())<div class="weekly-empty-workspace"><x-icon name="calendar" size="26" /><h3>Belum ada jadwal kuliah.</h3><p>{{ auth()->user()->isAdmin() ? 'Tambahkan kelas pertama untuk mulai menata jadwal.' : 'Jadwal akan tampil setelah ditambahkan oleh admin.' }}</p></div>@endif

            <div class="weekly-grid">
                @foreach($days as $number => $name)
                    @php($daySchedules = $groupedSchedules->get($number, collect()))
                    <section class="weekly-day" aria-labelledby="schedule-day-{{ $number }}" data-today="{{ $clock['dayOfWeek'] === $number ? 'true' : 'false' }}"
                        :data-today="clock.dayOfWeek === {{ $number }} ? 'true' : 'false'" x-show="!activeFilters.day || Number(activeFilters.day) === {{ $number }}">
                        <header class="weekly-day-heading"><div><p class="workspace-eyebrow">{{ str_pad($number, 2, '0', STR_PAD_LEFT) }} / PEKAN</p><h3 id="schedule-day-{{ $number }}">{{ $name }}</h3></div><span class="weekly-today-label" x-show="clock.dayOfWeek === {{ $number }}" @if($clock['dayOfWeek'] !== $number) style="display:none" @endif>Hari ini</span></header>
                        <p class="weekly-day-count" x-text="countInDay({{ $number }}) + ' kelas'">{{ $daySchedules->count() }} kelas</p>
                        <div class="weekly-day-classes">
                            @foreach($daySchedules as $schedule)<x-schedules.class-card :livewire="true" :wire:key="'schedule-'.$schedule->id" :schedule="$schedule" />@endforeach
                            <p class="weekly-day-empty" x-show="countInDay({{ $number }}) === 0" @if($daySchedules->isNotEmpty()) style="display:none" @endif>{{ $daySchedules->isEmpty() ? 'Ruang untuk hal lainnya. Belum ada kelas.' : 'Tidak ada kelas yang sesuai filter.' }}</p>
                        </div>
                    </section>
                @endforeach
            </div>
            <p class="weekly-no-results" role="status" x-cloak x-show="items.length > 0 && filteredSchedules.length === 0">Tidak ada mata kuliah yang sesuai. Coba kata lain atau reset filter.</p>
        </section>
    </section>
