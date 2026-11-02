@php($livewireForm = $livewireForm ?? false)
@php($day = $livewireForm ? (string) $schedule->day_of_week : (is_scalar(old('day_of_week', $schedule->day_of_week)) ? (string) old('day_of_week', $schedule->day_of_week) : ''))
<x-editor.errors subject="Jadwal" />
<div class="editor-card-body">
    <section aria-labelledby="schedule-course-heading"><p class="workspace-eyebrow">MAKE ROOM FOR LEARNING</p><h2 id="schedule-course-heading">Detail perkuliahan</h2><p class="editor-section-copy">Simpan informasi kelas agar kegiatan kuliah lebih terarah.</p>
        <div class="editor-fields">
            <x-editor.field name="course_name" :wire:model="$livewireForm ? 'data.course_name' : null" :old-input="!$livewireForm" label="Nama mata kuliah" :value="$schedule->course_name" :required="true" maxlength="255" autofocus placeholder="Contoh: Rekayasa Perangkat Lunak" />
            <div class="editor-field-row"><x-editor.field name="lecturer" :wire:model="$livewireForm ? 'data.lecturer' : null" :old-input="!$livewireForm" label="Dosen" :value="$schedule->lecturer" maxlength="255" placeholder="Nama dosen pengampu" /><x-editor.field name="room" :wire:model="$livewireForm ? 'data.room' : null" :old-input="!$livewireForm" label="Ruangan" :value="$schedule->room" maxlength="255" placeholder="Contoh: Gedung A, ruang 204" /></div>
            <x-editor.field name="notes" :wire:model="$livewireForm ? 'data.notes' : null" :old-input="!$livewireForm" label="Catatan" type="textarea" :value="$schedule->notes" rows="5" placeholder="Tambahkan informasi kelas atau hal yang perlu disiapkan..." />
        </div>
    </section>
    <section class="editor-planning" aria-labelledby="schedule-time-heading"><p class="workspace-eyebrow">YOUR WEEKLY RHYTHM</p><h2 id="schedule-time-heading">Hari & waktu</h2><p class="editor-section-copy">Gunakan waktu WIB (Asia/Jakarta). Jadwal bersebelahan diperbolehkan.</p>
        <div class="editor-fields">
            <x-editor.field name="day_of_week" :wire:model="$livewireForm ? 'data.day_of_week' : null" :old-input="!$livewireForm" label="Hari kuliah" type="select" :required="true"><option value="">Pilih hari</option>@foreach(\App\Models\Schedule::DAYS as $value => $label)<option value="{{ $value }}" @selected($day === (string) $value)>{{ $label }}</option>@endforeach</x-editor.field>
            <x-editor.field name="start_time" :wire:model="$livewireForm ? 'data.start_time' : null" :old-input="!$livewireForm" label="Waktu mulai" type="time" :value="$schedule->start_time ? substr($schedule->start_time, 0, 5) : ''" :required="true" step="60" />
            <x-editor.field name="end_time" :wire:model="$livewireForm ? 'data.end_time' : null" :old-input="!$livewireForm" label="Waktu selesai" type="time" :value="$schedule->end_time ? substr($schedule->end_time, 0, 5) : ''" :required="true" step="60" hint="Harus setelah waktu mulai pada hari yang sama." />
        </div>
    </section>
</div>
<x-editor.actions :label="$submitLabel" :loading-action="$livewireForm ? 'save' : null" :cancel="$schedule->exists ? route('schedules.show', $schedule) : route('schedules.index')" />
