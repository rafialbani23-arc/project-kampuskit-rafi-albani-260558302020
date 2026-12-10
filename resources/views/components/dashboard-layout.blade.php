@props(['title' => 'Dashboard', 'livewire' => false])
@php
    $navigation = app(\App\Support\WorkspaceNavigation::class);
    $navigationGroups = $navigation->groups(auth()->user());
    $menuItems = $navigation->searchItems(auth()->user());
@endphp
<x-layout :title="$title" :dashboard="true" :livewire="$livewire">
    <div x-data="dashboard" data-menu-items='@json($menuItems)' @pageshow.window="resetMenuSearch()" @keydown.escape.window="closeSidebar()" class="workspace">
        <a href="#main-content" class="workspace-skip">Lewati ke konten</a>
        <div x-cloak x-show="sidebarOpen && !desktop" x-transition.opacity.duration.200ms
            class="workspace-overlay" @click="closeSidebar()" aria-hidden="true"></div>

        <x-dashboard.sidebar :groups="$navigationGroups" />

        <div class="workspace-body" :inert="sidebarOpen && !desktop">
            <x-dashboard.topbar :title="$title" />
            <main id="main-content" tabindex="-1" class="workspace-main" data-page="{{ request()->route()?->getName() }}">
                {{ $slot }}
            </main>
            <footer class="workspace-footer">
                <span>&copy; {{ now('Asia/Jakarta')->year }} KampusKit</span>
                <span>Kuliah dan keseharian, satu tempat.</span>
            </footer>
        </div>
    </div>
</x-layout>
