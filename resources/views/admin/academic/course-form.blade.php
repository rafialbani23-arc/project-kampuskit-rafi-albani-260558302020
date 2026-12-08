<x-dashboard-layout :title="$course->exists ? 'Edit mata kuliah dan nilai' : 'Tambah mata kuliah mahasiswa'">
    <x-workspace.page-heading section="Administrasi akademik" :title="$course->exists ? 'Edit mata kuliah dan nilai' : 'Tambah mata kuliah'" :description="$student->name.' · '.$semester->name.' · '.$semester->academic_year" />
    <form method="POST" action="{{ $course->exists ? route('admin.students.semesters.courses.update', [$student, $semester, $course]) : route('admin.students.semesters.courses.store', [$student, $semester]) }}" class="campus-panel admin-workspace admin-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()" @pagehide.window="reset()">
        @csrf @if($course->exists) @method('PUT') @endif
        <x-editor.errors />
        <div class="editor-fields">
            <x-editor.field name="course_name" label="Nama mata kuliah" :value="$course->course_name" required maxlength="255" />
            <x-editor.field name="course_code" label="Kode mata kuliah" :value="$course->course_code" maxlength="255" />
            <x-editor.field name="credits" label="SKS" type="number" :value="$course->credits" min="1" max="6" required />
            <x-editor.field name="grade" label="Nilai" type="select"><option value="">Belum dinilai</option>@foreach(\App\Enums\AcademicGrade::cases() as $grade)<option value="{{ $grade->value }}" @selected(old('grade', $course->grade) === $grade->value)>{{ $grade->value }} · {{ number_format($grade->points() / 100, 2) }}</option>@endforeach</x-editor.field>
            <x-editor.field name="reason" label="Alasan pencatatan atau perubahan" type="textarea" required maxlength="2000" rows="3" hint="Perubahan akan tercatat bersama nama admin dan waktunya." />
        </div>
        <div class="academic-actions"><button class="notes-primary-button" :disabled="submitting"><span x-show="!submitting">Simpan mata kuliah</span><span x-cloak x-show="submitting" role="status">Menyimpan…</span></button><a href="{{ route('admin.students.semesters.show', [$student, $semester]) }}">Batal</a></div>
    </form>
</x-dashboard-layout>
