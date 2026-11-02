<x-academic.layout title="Target Grade Simulator" description="Rencanakan langkah berikutnya dengan perhitungan dari rekam akademikmu. Simulasi tidak mengubah nilai atau membuat mata kuliah.">
    <x-slot:actions><a class="academic-secondary-button" href="{{ route('academic.semesters.index') }}">Kembali ke akademik</a></x-slot:actions>
    <section class="academic-overview" aria-label="Kondisi akademik saat halaman dibuka">
        <x-academic.metric label="IPK saat ini" :value="$summary['gpa_label']" icon="calculator" description="Berdasarkan nilai yang sudah tercatat" />
        <x-academic.metric label="Total SKS dinilai" :value="$summary['graded_credits']" icon="check" description="Termasuk mata kuliah bernilai E" />
        <x-academic.metric label="Total SKS belum dinilai" :value="$summary['ungraded_credits']" icon="clock" description="Belum masuk perhitungan IPK" />
    </section>
    @if($summary['gpa'] === null)<p class="academic-gpa-notice">IPK belum tersedia. Kamu tetap dapat merencanakan SKS berikutnya.</p>@endif
    <noscript><p class="academic-gpa-notice">Aktifkan JavaScript untuk menggunakan simulator interaktif.</p></noscript>
    <div class="target-simulator-grid">
        <x-academic.target-form mode="cumulative" :initial="['mode' => 'cumulative', 'endpoint' => route('academic.simulations.cumulative')]" />
        @if($semesters->isEmpty())
            <section class="target-simulator-panel"><p class="workspace-eyebrow">SEMESTER PLANNING</p><h2>Target IP semester</h2><x-academic.empty title="Belum ada semester." description="Tambahkan semester dan mata kuliah agar target IP semester dapat direncanakan." :href="route('academic.semesters.create')" action="Tambah semester" /></section>
        @else
            <x-academic.target-form mode="semester" :initial="['mode' => 'semester', 'semesters' => $semesters->all(), 'semesterId' => $selectedSemester]" :semesters="$semesters" />
        @endif
    </div>
    <section class="target-grade-reference" aria-labelledby="grade-reference-title"><div><p class="workspace-eyebrow">THE GRADE REFERENCE</p><h2 id="grade-reference-title">Satu skala, banyak kemungkinan.</h2><p>Skala default KampusKit dapat berbeda dari aturan kampusmu. Kebutuhan simulasi adalah rata-rata tertimbang SKS, bukan janji satu nilai huruf pasti cukup.</p></div><table><caption class="sr-only">Referensi bobot nilai akademik KampusKit</caption><thead><tr><th scope="col">Nilai</th><th scope="col">Bobot</th></tr></thead><tbody>@foreach(\App\Enums\AcademicGrade::cases() as $grade)<tr><th scope="row">{{ $grade->value }}</th><td>{{ sprintf('%d.%02d', intdiv($grade->points(), \App\Enums\AcademicGrade::SCALE), $grade->points() % \App\Enums\AcademicGrade::SCALE) }}</td></tr>@endforeach</tbody></table></section>
</x-academic.layout>
