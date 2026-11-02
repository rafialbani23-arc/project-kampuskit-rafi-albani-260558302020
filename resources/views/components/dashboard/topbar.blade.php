@props(['title' => 'Dashboard'])
<header class="workspace-topbar">
    <div class="topbar-location">
        <button x-ref="sidebarTrigger" type="button" @click="desktop ? toggleSidebar() : openSidebar()"
            :aria-expanded="desktop ? !collapsed : sidebarOpen" aria-controls="dashboard-sidebar"
            :aria-label="desktop ? (collapsed ? 'Perluas sidebar' : 'Ringkas sidebar') : 'Buka navigasi'"
            class="workspace-icon-button" title="Atur navigasi">
            <x-icon name="panel" size="19" />
        </button>
        <nav aria-label="Breadcrumb" class="workspace-breadcrumb">
            <span>Workspace</span><span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span>
        </nav>
    </div>

    <div class="topbar-tools">
        <button type="button" class="workspace-icon-button mobile-search-toggle" aria-label="Cari menu"
            :aria-expanded="searchOpen" aria-controls="workspace-search"
            @click="searchOpen = !searchOpen; $nextTick(() => { if (searchOpen) $refs.menuSearch.focus() })">
            <x-icon name="search" size="19" />
        </button>
        <form id="workspace-search" x-cloak x-show="searchOpen || desktop" role="search"
            @submit.prevent="showSearchResults()" @keydown.escape.stop="searchOpen = false"
            @click.outside="searchOpen = false" class="workspace-search">
            <label for="menu-search" class="sr-only">Cari menu KampusKit</label>
            <x-icon name="search" size="16" />
            <input id="menu-search" x-ref="menuSearch" x-model="query" type="search" placeholder="Cari di workspace..."
                @input="if (desktop && collapsed) setSidebarCollapsed(false)" autocomplete="off">
            <span class="search-hint" aria-hidden="true">Menu</span>
        </form>

        <button type="button" @click="toggleTheme()" :aria-label="dark ? 'Aktifkan light mode' : 'Aktifkan dark mode'"
            :aria-pressed="dark" class="workspace-icon-button" title="Ganti tema">
            <span x-show="!dark"><x-icon name="moon" size="18" /></span>
            <span x-cloak x-show="dark"><x-icon name="sun" size="18" /></span>
        </button>

        <div class="topbar-dropdown" x-data="{ unreadCount: {{ $notificationUnreadCount ?? 0 }}, readIds: [], allRead: false }" @notification-read-confirmed.window="unreadCount = $event.detail.count; if ($event.detail.id === null) allRead = true; else readIds.push($event.detail.id)" @click.outside="notificationsOpen = false"
            @keydown.escape.stop="notificationsOpen = false; $refs.notificationTrigger.focus()">
            <button type="button" x-ref="notificationTrigger" @click="notificationsOpen = !notificationsOpen; profileOpen = false"
                :aria-expanded="notificationsOpen" aria-controls="notifications-panel" :aria-label="'Notifikasi, ' + unreadCount + ' belum dibaca'" class="workspace-icon-button" aria-label="Notifikasi, {{ $notificationUnreadCount ?? 0 }} belum dibaca">
                <x-icon name="bell" size="19" />
                @if(($notificationUnreadCount ?? 0) > 0)<span class="notification-unread-badge" aria-hidden="true" x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount">{{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}</span>@endif
            </button>
            <section id="notifications-panel" x-cloak x-show="notificationsOpen" x-transition.opacity.duration.200ms class="workspace-dropdown notification-dropdown">
                <div class="dropdown-heading"><h2>Notifikasi</h2><span class="workspace-eyebrow">INBOX</span></div>
                @if(($notificationPreview ?? collect())->isEmpty())
                    <div class="notification-empty"><x-icon name="bell" size="23" /><p>Belum ada notifikasi.</p><span>Pengingat deadline akan ditampilkan di sini.</span></div>
                @else
                    <ul class="notification-preview-list">@foreach($notificationPreview as $preview)<li><span><span x-text="allRead || readIds.includes(@js($preview->id)) || @js(!$preview->unread()) ? 'Sudah dibaca' : 'Belum dibaca'">{{ $preview->unread() ? 'Belum dibaca' : 'Sudah dibaca' }}</span> · <time datetime="{{ $preview->created_at->toIso8601String() }}">{{ $preview->created_at->timezone('Asia/Jakarta')->format('d/m H:i') }} WIB</time></span><p>{{ \Illuminate\Support\Str::limit($preview->data['message'] ?? 'Notifikasi baru.', 110) }}</p></li>@endforeach</ul>
                @endif
                <a href="{{ route('notifications.index') }}" class="dropdown-footnote notification-center-link">Lihat semua notifikasi &rarr;</a>
            </section>
        </div>

        <span class="topbar-divider" aria-hidden="true"></span>
        <div class="topbar-dropdown" @click.outside="profileOpen = false"
            @keydown.escape.stop="profileOpen = false; $refs.profileTrigger.focus()">
            <button type="button" x-ref="profileTrigger" @click="profileOpen = !profileOpen; notificationsOpen = false"
                :aria-expanded="profileOpen" aria-controls="profile-panel" aria-label="Menu profil" class="profile-trigger">
                <x-dashboard.avatar /><x-icon name="down" size="12" class="profile-chevron" />
            </button>
            <div id="profile-panel" x-cloak x-show="profileOpen" x-transition.opacity.duration.200ms class="workspace-dropdown profile-dropdown">
                <div class="dropdown-profile-copy"><p>{{ auth()->user()->name }}</p><span>{{ auth()->user()->email }}</span></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="workspace-logout"><x-icon name="logout" size="17" />Keluar dari akun</button>
                </form>
            </div>
        </div>
    </div>
</header>
