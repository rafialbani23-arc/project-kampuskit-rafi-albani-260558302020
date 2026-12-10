<x-academic.layout :livewire="true" :title="$course->course_name">
    <dl class="academic-course-detail"><dt>Semester</dt><dd>{{ $semester->name }} · {{ $semester->academic_year }}</dd><dt>Kode mata kuliah</dt><dd>{{ $course->course_code ?? 'Belum diisi' }}</dd><dt>SKS</dt><dd>{{ $course->credits }}</dd><dt>Nilai</dt><dd><x-academic.grade-badge :grade="$course->grade" /></dd></dl>
    @if(auth()->user()->role === \App\Models\User::ROLE_USER && $semester->user_id === auth()->id())<p class="notes-meta">Nilai resmi dikelola admin akademik. Jika ada kekeliruan, ajukan koreksi.</p><x-review-link kind="academic_correction" type="course" :record="$course->id" label="Ajukan koreksi data/nilai" />@endif
    <div class="academic-actions academic-detail-actions">
        @can('update', $course)<a class="academic-secondary-button" href="{{ route('academic.semesters.courses.edit', [$semester, $course]) }}">Edit mata kuliah</a>@endcan
        <a class="academic-secondary-button" href="{{ route('academic.semesters.show', $semester) }}">Kembali ke semester</a>
        @can('delete', $course)<livewire:delete-record resource="courses" :record-id="$course->id" :parent-id="$semester->id" label="Hapus mata kuliah" />@endcan
    </div>
</x-academic.layout>
