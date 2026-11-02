<x-dashboard-layout :title="$definition[0]" :livewire="true">
<header class="notes-page-heading"><div><p class="workspace-eyebrow">YOUR CAMPUS, CONNECTED</p><h1>{{ $definition[0] }}</h1><p>Ruang untuk merencanakan kehidupan kampus dengan lebih tenang.</p></div></header>
<livewire:dynamic-component :is="$definition[3]" />
</x-dashboard-layout>
