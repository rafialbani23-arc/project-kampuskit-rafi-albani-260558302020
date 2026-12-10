<x-dashboard-layout :title="$semester->exists ? 'Edit semester mahasiswa' : 'Tambah semester mahasiswa'">
    <x-workspace.page-heading section="Administrasi akademik" :title="$semester->exists ? 'Edit semester' : 'Tambah semester'" :description="'Mahasiswa penerima: '.$student->name.' · '.$student->email" />
    <form method="POST" action="{{ $semester->exists ? route('admin.students.semesters.update', [$student, $semester]) : route('admin.students.semesters.store', $student) }}" class="campus-panel admin-workspace admin-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()" @pagehide.window="reset()">
        @csrf @if($semester->exists) @method('PUT') @endif
        <x-editor.errors />
        <div class="editor-fields">
            <x-editor.field name="name" label="Nama semester" :value="$semester->name" required maxlength="255" />
            <x-editor.field name="academic_year" label="Tahun akademik" :value="$semester->academic_year" required placeholder="2026/2027" hint="Gunakan dua tahun berurutan." />
            <x-editor.field name="semester_number" label="Nomor semester" type="number" :value="$semester->semester_number" min="1" max="14" required />
            <x-editor.field name="reason" label="Alasan pencatatan atau perubahan" type="textarea" required maxlength="2000" rows="3" />
        </div>
        <div class="academic-actions"><button class="notes-primary-button" :disabled="submitting"><span x-show="!submitting">Simpan semester</span><span x-cloak x-show="submitting" role="status">Menyimpan…</span></button><a href="{{ route('admin.students.show', $student) }}">Batal</a></div>
    </form>
</x-dashboard-layout>
