@php
    $campusMenus = ['Magang & Beasiswa' => 'opportunities', 'Event & Lomba' => 'events', 'Marketplace Mahasiswa' => 'marketplace', 'Forum Diskusi' => 'forum', 'Hotline Darurat' => 'hotline', 'Pengaturan' => 'settings', 'Anggaran Kos' => 'budget', 'Pengingat Jadwal' => 'reminders'];
    $groups = [
        'Workspace' => [
            ['Dashboard', 'grid', 'dashboard'],
            ['Manajemen Tugas & Jadwal', 'tasks', 'tasks.index'],
            ['Jadwal Kuliah', 'calendar', 'schedules.index'],
            ['Repositori Catatan Kuliah', 'book', 'notes.index'],
            ['Akademik & IPK', 'calculator', 'academic.semesters.index'],
            ['Pengingat Jadwal', 'bell', false],
        ],
        'Kehidupan kampus' => [
            ['Magang & Beasiswa', 'briefcase', false],
            ['Event & Lomba', 'trophy', false],
            ['Marketplace Mahasiswa', 'bag', false],
            ['Anggaran Kos', 'wallet', false],
            ['Forum Diskusi', 'chat', false],
        ],
        'Lainnya' => [
            ['Hotline Darurat', 'phone', false],
            ['Pengaturan', 'settings', false],
        ],
    ];
    $labels = collect($groups)->flatten(1)->pluck(0)->all();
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

    <nav aria-label="Menu KampusKit" class="sidebar-navigation">
        @foreach($groups as $group => $items)
            <div class="sidebar-group" x-show="hasMatches(@js(array_column($items, 0)))">
                <p class="sidebar-section-label sidebar-label">{{ $group }}</p>
                <div class="sidebar-links">
                    @foreach($items as [$label, $icon, $destination])
                        @php($campusKey = $campusMenus[$label] ?? null)
                        @php($availabilityLabel = $campusKey ? 'Menunggu migration' : 'Segera Hadir')
                        @php($destination = $campusKey && \App\Support\Campus\Modules::ready($campusKey) ? \App\Support\Campus\Modules::ALL[$campusKey][2] : $destination)
                        <div x-show="matches(@js($label))" class="sidebar-item">
                            @if($destination)
                                @php($active = request()->routeIs($destination === 'dashboard' ? 'dashboard' : ($campusKey ? $destination : explode('.', $destination)[0].'.*')))
                                <a href="{{ route($destination) }}" @if($active) aria-current="page" @endif @class(['sidebar-link', 'is-active' => $active]) title="{{ $label }}">
                                    <x-icon :name="$icon" size="18" />
                                    <span class="sidebar-label">{{ $label }}</span>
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
        <p x-cloak x-show="query.trim() && !hasMatches(@js($labels))" role="status" class="sidebar-no-results">
            Menu tidak ditemukan. Coba kata lain.
        </p>
    </nav>

    <div class="sidebar-account" aria-label="Profil mahasiswa">
        <x-dashboard.avatar />
        <div class="sidebar-label sidebar-account-copy">
            <p title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</p>
            <span>Mahasiswa</span>
        </div>
        <span class="sidebar-label account-indicator" aria-hidden="true"></span>
    </div>
</aside>
