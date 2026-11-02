@props(['schedules', 'clock', 'todaySchedules', 'currentClass', 'nextClass'])
<section class="weekly-today-panel" aria-labelledby="today-schedule-heading">
    <header class="weekly-today-heading"><div><p class="workspace-eyebrow">A MOMENT FOR TODAY</p><h2 id="today-schedule-heading">Jadwal Hari Ini</h2></div><div class="weekly-live-date"><time :datetime="clock.isoDate" x-text="clock.dateLabel" datetime="{{ $clock['isoDate'] }}">{{ $clock['dateLabel'] }}</time><span x-text="clock.timeLabel">{{ $clock['timeLabel'] }}</span></div></header>
    <div class="weekly-today-content">
        <div class="weekly-next-area">
            <div class="weekly-current-class" x-show="currentClass" @if(!$currentClass) style="display:none" @endif>
                <span class="weekly-live-indicator" aria-hidden="true"></span><div><p>Sedang berlangsung</p><a href="{{ $currentClass ? route('schedules.show', $currentClass) : route('schedules.index') }}" :href="currentClass?.show_url || @js(route('schedules.index'))" x-text="currentClass?.course_name ?? ''">{{ $currentClass?->course_name }}</a></div>
            </div>
            <div class="weekly-next-class" x-show="nextClass" @if(!$nextClass) style="display:none" @endif>
                <p class="workspace-eyebrow">KELAS BERIKUTNYA</p><h3><a href="{{ $nextClass ? route('schedules.show', $nextClass) : route('schedules.index') }}" :href="nextClass?.show_url || @js(route('schedules.index'))" x-text="nextClass?.course_name ?? ''">{{ $nextClass?->course_name }}</a></h3>
                <p class="weekly-next-time" x-text="nextClass ? nextClass.start_time.slice(0, 5) + '–' + nextClass.end_time.slice(0, 5) + ' WIB' : ''">{{ $nextClass ? substr($nextClass->start_time, 0, 5).'–'.substr($nextClass->end_time, 0, 5).' WIB' : '' }}</p>
            </div>
            <div class="weekly-next-empty" x-show="!nextClass" @if($nextClass) style="display:none" @endif><x-icon name="calendar" size="24" /><h3>Tidak ada kelas berikutnya.</h3><p x-text="todayClasses.length === 0 ? 'Hari ini belum memiliki jadwal kelas.' : currentClass ? 'Kelas terakhir hari ini sedang berlangsung.' : 'Seluruh kelas hari ini telah selesai.'">{{ $todaySchedules->isEmpty() ? 'Hari ini belum memiliki jadwal kelas.' : ($currentClass ? 'Kelas terakhir hari ini sedang berlangsung.' : 'Seluruh kelas hari ini telah selesai.') }}</p></div>
        </div>
        <div class="weekly-today-agenda"><p class="weekly-agenda-label">AGENDA HARI INI <span x-text="todayClasses.length + ' kelas'">{{ $todaySchedules->count() }} kelas</span></p>
            <ul>
                @foreach($schedules as $schedule)
                    @php($initialState = $schedule->end_time <= $clock['time'] ? 'finished' : ($schedule->start_time <= $clock['time'] ? 'ongoing' : 'upcoming'))
                    <li wire:key="today-schedule-{{ $schedule->id }}" x-show="clock.dayOfWeek === {{ $schedule->day_of_week }}" @if($schedule->day_of_week !== $clock['dayOfWeek']) style="display:none" @endif>
                        <div class="weekly-agenda-time">{{ substr($schedule->start_time, 0, 5) }}<span>{{ substr($schedule->end_time, 0, 5) }}</span></div>
                        <div class="weekly-agenda-course"><a href="{{ route('schedules.show', $schedule) }}">{{ $schedule->course_name }}</a>@if($schedule->room)<span>{{ $schedule->room }}</span>@endif</div>
                        <span class="weekly-class-state" :data-state="stateOf({{ $schedule->id }})" data-state="{{ $initialState }}" x-text="stateLabel({{ $schedule->id }})">{{ ['finished' => 'Selesai', 'ongoing' => 'Berlangsung', 'upcoming' => 'Akan datang'][$initialState] }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="weekly-today-empty" x-show="todayClasses.length === 0" @if($todaySchedules->isNotEmpty()) style="display:none" @endif>Belum ada kelas hari ini. Jadwal mingguanmu tetap tersedia di bawah.</p>
        </div>
    </div>
</section>
