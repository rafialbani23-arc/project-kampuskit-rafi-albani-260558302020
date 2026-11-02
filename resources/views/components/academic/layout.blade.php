@props(['livewire' => false, 'title', 'description' => 'Susun perjalanan belajarmu, satu semester pada satu waktu.'])
<x-dashboard-layout :livewire="$livewire" :title="$title">
    <div class="academic-workspace">
        <nav class="academic-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('academic.semesters.index') }}">Akademik</a><span aria-hidden="true">/</span><span>{{ $title }}</span></nav>
        <header class="academic-heading"><div><p class="workspace-eyebrow">YOUR ACADEMIC CHAPTERS</p><h1>{{ $title }}</h1><p>{{ $description }}</p></div>@isset($actions)<div class="academic-actions">{{ $actions }}</div>@endisset</header>
        @if(session('status'))<p role="status" class="notes-notice">{{ session('status') }}</p>@endif
        @if($errors->any())<div role="alert" class="notes-form-error-summary"><p>Data belum disimpan. Periksa kolom yang ditandai.</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        {{ $slot }}
    </div>
</x-dashboard-layout>
