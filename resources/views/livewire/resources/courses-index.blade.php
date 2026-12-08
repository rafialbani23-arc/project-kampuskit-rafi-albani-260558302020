    <div class="academic-semester-summary"><p><strong>{{ $semester->courses_count }}</strong> mata kuliah</p><span aria-hidden="true"></span><p><strong>{{ (int) $semester->courses_sum_credits }}</strong> total SKS</p><a href="{{ route('academic.semesters.index') }}">Semua semester <x-icon name="arrow" size="15" /></a></div>
    <section class="academic-grade-summary" aria-labelledby="grade-summary-title">
        <div class="academic-section-heading"><div><p class="workspace-eyebrow">NILAI SEMESTER</p><h2 id="grade-summary-title">Ringkasan Nilai</h2></div></div>
        <dl><div><dt>IP Semester</dt><dd>{{ $summary['gpa_label'] }}</dd></div><div><dt>Total SKS</dt><dd>{{ $summary['total_credits'] }}</dd></div><div><dt>SKS Dinilai</dt><dd>{{ $summary['graded_credits'] }}</dd></div><div><dt>SKS Belum Dinilai</dt><dd>{{ $summary['ungraded_credits'] }}</dd></div><div><dt>Total mutu tertimbang</dt><dd>{{ $summary['weighted_points_label'] }}</dd></div></dl>
        <p>Skala default KampusKit. Mutu tertimbang = jumlah SKS × bobot nilai. Nilai E dihitung; nilai kosong belum dihitung.</p>
        @if($summary['gpa'] === null)<p role="status">IP Semester belum tersedia karena belum ada mata kuliah yang dinilai.</p>@endif
    </section>
    <div class="academic-section-heading"><div><p class="workspace-eyebrow">MATA KULIAH</p><h2>Daftar mata kuliah</h2></div></div>
    @if($courses->isEmpty())
        <x-academic.empty title="Ruang untuk ilmu baru." description="Belum ada mata kuliah pada semester ini. Data akan tampil setelah dicatat oleh admin akademik." :href="auth()->user()->can('update', $semester) ? route('academic.semesters.courses.create', $semester) : null" action="Tambah mata kuliah" />
    @else
        <ul class="academic-course-list" aria-label="Daftar mata kuliah">
            @foreach($courses as $course)
                <li wire:key="course-{{ $course->id }}" class="academic-course-row"><div class="academic-course-copy"><span>{{ $course->course_code ?? 'Tanpa kode' }}</span><h3><a href="{{ route('academic.semesters.courses.show', [$semester, $course]) }}">{{ $course->course_name }}</a></h3></div><span class="academic-credits">{{ $course->credits }} SKS</span><x-academic.grade-badge :grade="$course->grade" /><div class="academic-row-actions"><a href="{{ route('academic.semesters.courses.show', [$semester, $course]) }}" aria-label="Detail {{ $course->course_name }}">Detail</a>@can('update', $course)<a href="{{ route('academic.semesters.courses.edit', [$semester, $course]) }}" aria-label="Edit {{ $course->course_name }}">Edit</a><form wire:submit="deleteRecord({{ $course->id }})" wire:confirm="Hapus mata kuliah ini?" wire:loading.attr="inert" method="POST" action="{{ route('academic.semesters.courses.destroy', [$semester, $course]) }}" >@csrf @method('DELETE')<button type="submit" aria-label="Hapus {{ $course->course_name }}">Hapus</button></form>@endcan</div></li>
            @endforeach
        </ul>
    @endif
    <x-notes.pagination :livewire="true" :notes="$courses" />
    @can('delete', $semester)<div class="academic-danger-zone"><div><h2>Hapus semester</h2><p>Seluruh mata kuliah pada semester ini juga akan dihapus.</p></div><livewire:delete-record resource="semesters" :record-id="$semester->id" label="Hapus semester" confirmation="Hapus semester beserta seluruh mata kuliahnya?" /></div>@endcan
