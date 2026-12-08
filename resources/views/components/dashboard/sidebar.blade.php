@props(['groups'])
@php
    $adminArea = \App\Support\WorkspaceContext::isAdministration();
@endphp

<aside id="dashboard-sidebar" x-ref="sidebar" :class="{ 'is-open': sidebarOpen }"
    class="workspace-sidebar" aria-label="Sidebar navigasi" @keydown.tab="trapSidebar($event)"
    :inert="!desktop && !sidebarOpen">
    <div class="sidebar-brand-row">
        <x-dashboard.brand />
        <button x-ref="sidebarClose" type="button" @click="closeSidebar()"
            class="workspace-icon-button sidebar-mobile-close" aria-label="Tutup navigasi">
            <x-icon name="close" size="18" />
        </button>
    </div>

    <nav x-ref="sidebarNavigation" @click="rememberSidebarNavigation($event)" aria-label="Menu KampusKit" class="sidebar-navigation" data-workspace="{{ $adminArea ? 'admin' : 'personal' }}">
        @foreach($groups as $group => $items)
            <div class="sidebar-group">
                <p class="sidebar-section-label sidebar-label">{{ $group }}</p>
                <div class="sidebar-links">
                    @foreach($items as $item)
                        @php
                            $label = $item['original'];
                            $icon = $item['icon'];
                            $destination = $item['destination'];
                            $availabilityLabel = $item['unavailable'];
                            $pattern = in_array($destination, ['dashboard', 'admin.dashboard'], true) || str_starts_with($destination ?: '', 'campus.')
                                ? $destination
                                : (str_starts_with($destination ?: '', 'admin.') ? \Illuminate\Support\Str::beforeLast($destination, '.') : explode('.', $destination ?: '')[0]).'.*';
                            $active = $destination && (request()->routeIs($pattern) || (str_starts_with($destination, 'campus.') && request()->routeIs($destination.'.*')));
                        @endphp
                        <div class="sidebar-item">
                            @if($destination)
                                <a href="{{ route($destination) }}" @if($active) aria-current="page" @endif @class(['sidebar-link', 'is-active' => $active]) title="{{ $label }}">
                                    <x-icon :name="$icon" size="18" />
                                    <span class="sidebar-label">{{ $item['label'] }}</span>
                                    @if($active)<span class="sidebar-active-dot sidebar-label" aria-hidden="true"></span>@endif
                                </a>
                            @else
                                <button type="button" disabled class="sidebar-link is-unavailable"
                                    aria-label="{{ $label }} — {{ $availabilityLabel }}" title="{{ $label }} — {{ $availabilityLabel }}">
                                    <x-icon :name="$icon" size="18" />
                                    <span class="sidebar-label sidebar-item-copy">
                                        <span>{{ $label }}</span>
                                        <span class="sidebar-coming-soon">{{ $availabilityLabel }}</span>
                                    </span>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

    </nav>

    <div class="sidebar-account" aria-label="Profil akun">
        <x-dashboard.avatar />
        <div class="sidebar-label sidebar-account-copy">
            <p title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</p>
            <span>{{ \App\Models\User::ROLE_LABELS[auth()->user()->role] ?? 'Akses perlu diperbarui' }}</span>
        </div>
        <span class="sidebar-label account-indicator" aria-hidden="true"></span>
    </div>
</aside>
