@props(['title', 'description', 'back', 'section', 'eyebrow', 'livewire' => false])
<x-dashboard-layout :title="$title" :livewire="$livewire">
    <div class="workspace-editor">
        <nav class="editor-breadcrumb" aria-label="Breadcrumb"><a href="{{ $back }}">{{ $section }}</a><span aria-hidden="true">/</span><span>{{ $title }}</span></nav>
        <header class="editor-heading"><p class="workspace-eyebrow">{{ $eyebrow }}</p><h1>{{ $title }}</h1><p>{{ $description }}</p></header>
        @if(session('status'))<p role="status" class="notes-notice">{{ session('status') }}</p>@endif
        {{ $slot }}
    </div>
</x-dashboard-layout>
