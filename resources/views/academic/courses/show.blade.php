<x-academic.layout :livewire="true" :title="$course->course_name">
    <dl class="academic-course-detail"><dt>Semester</dt><dd>{{ $semester->name }} · {{ $semester->academic_year }}</dd><dt>Kode mata kuliah</dt><dd>{{ $course->course_code ?? 'Belum diisi' }}</dd><dt>SKS</dt><dd>{{ $course->credits }}</dd><dt>Nilai</dt><dd><x-academic.grade-badge :grade="$course->grade" /></dd></dl>
    <div class="academic-actions academic-detail-actions">
        <a class="academic-secondary-button" href="{{ route('academic.semesters.courses.edit', [$semester, $course]) }}">Edit mata kuliah</a>
        <a class="academic-secondary-button" href="{{ route('academic.semesters.show', $semester) }}">Kembali ke semester</a>
        <livewire:delete-record resource="courses" :record-id="$course->id" :parent-id="$semester->id" label="Hapus mata kuliah" />
    </div>
</x-academic.layout>
