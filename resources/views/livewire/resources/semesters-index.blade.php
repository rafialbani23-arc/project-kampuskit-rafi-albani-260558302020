<div class="academic-overview-toolbar">
    <div><h2>Ringkasan akademik</h2><p>Semester, SKS, dan nilai yang tercatat untuk akunmu.</p></div>
</div>

    <section class="academic-overview" aria-label="Ringkasan akademik">
        <x-academic.metric label="Total semester" :value="$overview['semesters']" icon="book" description="Semester yang sudah dicatat" />
        <x-academic.metric label="Mata kuliah" :value="$overview['courses']" icon="grid" description="Tercatat di seluruh semester" />
        <x-academic.metric label="Total SKS" :value="$overview['credits']" icon="calculator" description="Seluruh SKS yang dicatat, termasuk yang belum dinilai" />
        <x-academic.metric label="IPK Kumulatif" :value="$gpa['gpa_label']" icon="calculator" description="Tertimbang berdasarkan SKS yang sudah dinilai" />
        <x-academic.metric label="Total SKS Dinilai" :value="$gpa['graded_credits']" icon="check" description="Termasuk mata kuliah bernilai E" />
        <x-academic.metric label="Total SKS Belum Dinilai" :value="$gpa['ungraded_credits']" icon="clock" description="Belum dimasukkan ke perhitungan IPK" />
    </section>
    @if($gpa['gpa'] === null)<p role="status" class="academic-gpa-notice">IPK belum tersedia. Ringkasan akan tersedia setelah nilai dicatat oleh admin akademik.</p>@endif
    <x-academic.progress :progress="$progress" />
    <div class="academic-section-heading"><div><p class="workspace-eyebrow">SEMESTER</p><h2>Semester milikmu</h2></div><span>{{ $semesters->total() }} semester</span></div>
    @if($semesters->isEmpty())
        <x-academic.empty title="Mulai dari semester pertamamu." description="Belum ada semester yang tercatat. Hubungi admin akademik untuk melengkapi data." :href="auth()->user()->can('create', \App\Models\AcademicSemester::class) ? route('academic.semesters.create') : null" action="Tambah semester" />
    @else
        <ul class="academic-semester-grid" aria-label="Daftar semester">@foreach($semesters as $semester)<x-academic.semester-card :wire:key="'semester-'.$semester->id" :semester="$semester" />@endforeach</ul>
    @endif
    <x-notes.pagination :livewire="true" :notes="$semesters" />
    <p class="academic-footnote">Skala default KampusKit · Seluruh entri bernilai, termasuk mata kuliah yang diulang, dihitung sesuai SKS. Kebijakan kampusmu dapat berbeda.</p>
