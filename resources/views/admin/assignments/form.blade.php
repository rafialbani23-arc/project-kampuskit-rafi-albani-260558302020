<x-dashboard-layout :title="$task->exists ? 'Edit penugasan' : 'Tambah penugasan'">
    <x-workspace.page-heading section="Administrasi akademik" :title="$task->exists ? 'Edit penugasan' : 'Tambah penugasan'" description="Isi tugas dan deadline dikelola admin. Mahasiswa penerima dapat memperbarui progresnya." />
    <form method="POST" action="{{ $task->exists ? route('admin.assignments.update', $task) : route('admin.assignments.store') }}" class="campus-panel admin-workspace admin-form" x-data="authSubmit" @submit="submit($event)" @pageshow.window="reset()" @pagehide.window="reset()">
        @csrf @if($task->exists) @method('PUT') @endif<x-editor.errors />
        @if($task->exists)<p>Mahasiswa penerima — {{ $selected->name }} ({{ $selected->email }})</p>@else
            <x-editor.field name="student_id" label="Mahasiswa penerima" type="select" required><option value="">Pilih mahasiswa</option>@if($selected)<option value="{{ $selected->id }}" selected>{{ $selected->name }} · {{ $selected->email }}</option>@endif @foreach($students as $student)@if($student->id !== $selected?->id)<option value="{{ $student->id }}" @selected((string)old('student_id') === (string)$student->id)>{{ $student->name }} · {{ $student->email }}</option>@endif @endforeach</x-editor.field>
            <p class="editor-field-hint">Untuk mahasiswa lain, pilih dari <a href="{{ route('admin.students.index') }}">daftar mahasiswa</a> lalu buka penugasan dari profil akademiknya.</p>
        @endif
        <x-editor.field name="title" label="Judul tugas" :value="$task->title" required maxlength="255" />
        <x-editor.field name="description" label="Deskripsi" type="textarea" :value="$task->description" rows="5" />
        <x-editor.field name="deadline" label="Deadline" type="date" :value="$task->deadline?->format('Y-m-d')" />
        <x-editor.field name="priority" label="Prioritas" type="select" required>@foreach(['low'=>'Rendah','medium'=>'Sedang','high'=>'Tinggi'] as $value=>$label)<option value="{{ $value }}" @selected(old('priority', $task->priority) === $value)>{{ $label }}</option>@endforeach</x-editor.field>
        <x-editor.field name="status" label="Status" type="select" required>@foreach(['todo'=>'Belum dikerjakan','in_progress'=>'Dalam proses','done'=>'Selesai'] as $value=>$label)<option value="{{ $value }}" @selected(old('status', $task->status) === $value)>{{ $label }}</option>@endforeach</x-editor.field>
        <div class="academic-actions"><button class="notes-primary-button" :disabled="submitting">Simpan penugasan</button><a href="{{ route('admin.assignments.index') }}">Batal</a></div>
    </form>
    @if($students){{ $students->links('pagination::tailwind') }}@endif
</x-dashboard-layout>
