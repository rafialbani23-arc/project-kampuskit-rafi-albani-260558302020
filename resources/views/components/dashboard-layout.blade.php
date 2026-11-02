@props(['title' => 'Dashboard', 'livewire' => false])
<x-layout :title="$title" :dashboard="true" :livewire="$livewire">
    <div x-data="dashboard" @keydown.escape.window="closeSidebar()" class="workspace">
        <a href="#main-content" class="workspace-skip">Lewati ke konten</a>
        <div x-cloak x-show="sidebarOpen && !desktop" x-transition.opacity.duration.200ms
            class="workspace-overlay" @click="closeSidebar()" aria-hidden="true"></div>

        <x-dashboard.sidebar />

        <div class="workspace-body" :inert="sidebarOpen && !desktop">
            <x-dashboard.topbar :title="$title" />
            <main id="main-content" tabindex="-1" class="workspace-main">
                {{ $slot }}
            </main>
            <footer class="workspace-footer">
                <span>&copy; {{ now('Asia/Jakarta')->year }} KampusKit</span>
                <span>Ruang untuk langkah besarmu.</span>
            </footer>
        </div>
    </div>
</x-layout>
