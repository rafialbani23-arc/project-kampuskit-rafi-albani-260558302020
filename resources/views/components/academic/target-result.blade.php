@props(['mode'])
<template x-if="result !== null">
    <section class="target-result" :class="'target-result-' + result.status" aria-labelledby="{{ $mode }}-result-title">
        <p class="workspace-eyebrow">YOUR POSSIBLE NEXT CHAPTER</p><h3 id="{{ $mode }}-result-title" x-text="statusLabel"></h3>
        <p x-text="result.message"></p>
        <dl>
            <div><dt>{{ $mode === 'cumulative' ? 'IPK saat ini' : 'IP semester saat ini' }}</dt><dd x-text="result.current_gpa ?? 'Belum tersedia'"></dd></div>
            <div><dt>{{ $mode === 'cumulative' ? 'Target IPK' : 'Target IP semester' }}</dt><dd x-text="result.target_gpa"></dd></div>
            <div><dt>{{ $mode === 'cumulative' ? 'Rencana SKS' : 'SKS belum dinilai' }}</dt><dd x-text="result.planned_credits"></dd></div>
            <div class="target-required"><dt>Rata-rata nilai yang dibutuhkan</dt><dd x-text="result.required_average ?? 'Tidak ada SKS tersisa'"></dd></div>
            <div><dt>{{ $mode === 'cumulative' ? 'IPK minimum yang mungkin' : 'IP minimum yang mungkin' }}</dt><dd x-text="result.minimum_possible ?? 'Belum tersedia'"></dd></div>
            <div><dt>{{ $mode === 'cumulative' ? 'IPK maksimum yang mungkin' : 'IP maksimum yang mungkin' }}</dt><dd x-text="result.maximum_possible ?? 'Belum tersedia'"></dd></div>
            <div x-show="result.effective_minimum_average !== null"><dt>Kebutuhan minimum efektif</dt><dd x-text="result.effective_minimum_average"></dd></div>
        </dl>
        <p x-show="result.status === 'impossible'" class="target-impossible-note">Bobot maksimum adalah 4.00. Kebutuhan matematis di atas batas ini tidak dapat dipenuhi; status memakai presisi asli meskipun angka tampilan membulat menjadi 4.00. Batas efektif 4.00 tidak cukup untuk target ini.</p>
        <p class="target-result-note" x-show="result.required_average !== null">Kebutuhan ditampilkan dua desimal. Minimum efektif dibulatkan ke atas dan dibatasi pada skala 0–4; ini bukan rekomendasi satu nilai huruf.</p>
        <p class="target-result-note" x-text="result.recommendations.message"></p>
    </section>
</template>
