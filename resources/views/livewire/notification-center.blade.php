<div x-data="{ transportError: '' }" @workspace-request-state.window="if ($event.detail.id === $wire.$id) transportError = $event.detail.error">
<p wire:loading role="status" aria-live="polite">Memperbarui notifikasi…</p>
<p wire:offline role="alert">Koneksi terputus. Muat ulang untuk memastikan status terbaru.</p>
<p role="alert" x-show="transportError" x-text="transportError" x-cloak></p>
@if($feedback)<p role="status" class="notification-status">{{ $feedback }}</p>@endif
@error('filter')<p role="alert">{{ $message }}</p>@enderror

    <header class="notification-page-heading">
        <div><p class="workspace-eyebrow">NOTIFIKASI</p><h1>Notifikasi</h1><p>Pengingat tugas, kelas, dan kegiatan yang kamu simpan.</p></div>
        @if($notificationUnreadCount > 0)
            <form wire:submit="markAllRead" wire:loading.attr="inert" method="POST" action="{{ route('notifications.read-all') }}">@csrf<button type="submit" class="notification-read-all"><x-icon name="check" size="17" />Tandai semua dibaca</button></form>
        @endif
    </header>
    @if(session('status'))<p role="status" class="notification-status">{{ session('status') }}</p>@endif
    <div class="notification-center-toolbar">
        <nav aria-label="Filter notifikasi"><a wire:click.prevent="chooseFilter('all')" href="{{ route('notifications.index') }}" @if($filter === 'all') aria-current="page" @endif>Semua</a><a wire:click.prevent="chooseFilter('unread')" href="{{ route('notifications.index', ['filter' => 'unread']) }}" @if($filter === 'unread') aria-current="page" @endif>Belum dibaca <span>{{ $notificationUnreadCount }}</span></a></nav>
        <a href="{{ route('notifications.index', ['filter' => $filter]) }}" class="notification-refresh" wire:click.prevent="$refresh">Perbarui</a>
    </div>
    <p class="notification-sync-note">Diperbarui saat halaman workspace dibuka. Satu pengingat per tugas, kategori, dan tanggal Asia/Jakarta. Ini adalah riwayat pengingat pada tanggal yang tercantum.</p>
    <ul class="notification-center-list">
        @forelse($notifications as $notification)
            @php($task = $linkedTasks->get($notification->data['task_id'] ?? null))
            <li class="notification-center-item" wire:key="notification-{{ $notification->id }}" data-notification-id="{{ $notification->id }}" data-unread="{{ $notification->unread() ? 'true' : 'false' }}">
                <span class="notification-item-icon" aria-hidden="true"><x-icon name="bell" size="19" /></span>
                <article class="notification-item-content">
                    <div class="notification-item-heading"><h2>{{ $notification->data['title'] ?? 'Notifikasi' }}</h2><span>{{ $notification->unread() ? 'Belum dibaca' : 'Sudah dibaca' }}</span></div>
                    <p class="notification-item-message">{{ $notification->data['message'] ?? 'Informasi baru untukmu.' }}</p>
                    <p class="notification-item-date">Pengingat tercatat pada <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') }} WIB</time></p>
                    <div class="notification-item-actions">
                        @if($task)<a href="{{ route('tasks.show', $task) }}">Lihat tugas</a>@if($task->status === 'done')<span>Tugas sudah selesai</span>@endif
                        @elseif(($notification->data['campus_kind'] ?? '') === 'schedule')<a href="{{ route('schedules.index') }}">Buka jadwal kuliah</a>
                        @elseif(($notification->data['campus_kind'] ?? '') === 'review')<a href="{{ route('reviews.show', $notification->data['review_id']) }}">Lihat pengajuan</a>
                        @elseif(($notification->data['campus_kind'] ?? '') === 'event')<a href="{{ route('campus.events') }}">Buka event</a>@else<span>Tugas sudah tidak tersedia.</span>@endif
                        @if($notification->unread())
                            <form wire:submit="markRead('{{ $notification->id }}')" wire:loading.attr="inert" method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf @method('PATCH')<button type="submit">Tandai dibaca</button></form>
                        @endif
                    </div>
                </article>
            </li>
        @empty
            <li class="notification-center-empty"><x-icon name="bell" size="27" /><h2>{{ $filter === 'unread' ? 'Semua sudah terbaca.' : 'Belum ada notifikasi.' }}</h2><p>Pengingat muncul untuk tugas belum selesai dengan deadline besok, hari ini, atau yang sudah terlewat.</p><a href="{{ route('tasks.index') }}">Buka tugas</a></li>
        @endforelse
    </ul>
    <div class="notification-pagination"><x-notes.pagination :notes="$notifications" :livewire="true" /></div>

</div>
