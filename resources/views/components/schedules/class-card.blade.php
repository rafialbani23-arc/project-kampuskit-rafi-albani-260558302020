@props(['schedule', 'livewire' => false])
<article {{ $attributes }} id="schedule-{{ $schedule->id }}" class="weekly-class-card" data-schedule-id="{{ $schedule->id }}" x-show="matches({{ $schedule->id }})">
    <p class="weekly-class-time"><time datetime="{{ substr($schedule->start_time, 0, 5) }}">{{ substr($schedule->start_time, 0, 5) }}</time><span aria-hidden="true">—</span><time datetime="{{ substr($schedule->end_time, 0, 5) }}">{{ substr($schedule->end_time, 0, 5) }}</time></p>
    <h4><a href="{{ route('schedules.show', $schedule) }}">{{ $schedule->course_name }}</a></h4>
    @if($schedule->lecturer)<p class="weekly-class-info"><x-icon name="user" size="14" /><span><span class="sr-only">Dosen: </span>{{ $schedule->lecturer }}</span></p>@endif
    @if($schedule->room)<p class="weekly-class-info"><x-icon name="grid" size="14" /><span><span class="sr-only">Ruangan: </span>{{ $schedule->room }}</span></p>@endif
    @if($schedule->notes)<p class="weekly-class-notes">{{ \Illuminate\Support\Str::limit($schedule->notes, 130) }}</p>@endif
    <footer class="weekly-class-actions">
        <a href="{{ route('schedules.show', $schedule) }}" class="weekly-detail" aria-label="Detail jadwal {{ $schedule->course_name }}">Detail</a>
        <a href="{{ route('schedules.edit', $schedule) }}" aria-label="Edit jadwal {{ $schedule->course_name }}">Edit</a>
        <form method="POST" action="{{ route('schedules.destroy', $schedule) }}" @if($livewire) wire:submit="deleteRecord({{ $schedule->id }})" wire:confirm="Hapus jadwal kuliah ini?" wire:loading.attr="inert" @else @submit="confirmDeletion($event)" @endif>
            @csrf
            @method('DELETE')
            <button type="submit" aria-label="Hapus jadwal {{ $schedule->course_name }}">Hapus</button>
        </form>
    </footer>
</article>
