<section class="dashboard-card active-users-panel" wire:poll.visible.60s aria-labelledby="active-users-heading">
    <header class="card-heading">
        <div><h2 id="active-users-heading">Pengguna aktif</h2><p class="card-subtitle">Aktivitas dalam 5 menit terakhir.</p></div>
        <span class="active-users-symbol" aria-hidden="true"><x-icon name="activity" size="20" /></span>
    </header>
    @if($presence['available'])
        <ul class="active-users-list">
            @foreach($presence['users'] as $person)
                <li wire:key="active-user-{{ $person['id'] }}" @class(['is-current-user' => $person['self']])>
                    <span class="active-user-avatar" aria-hidden="true">{{ $person['initial'] }}</span>
                    <span class="active-user-name">{{ $person['name'] }}<small>{{ $person['self'] ? 'Anda' : 'Mahasiswa' }}</small></span>
                    <span class="active-user-label"><span aria-hidden="true"></span>Aktif</span>
                </li>
            @endforeach
        </ul>
        @if($presence['remaining'])<p class="active-users-footnote">Dan {{ $presence['remaining'] }} pengguna lainnya.</p>@endif
        <p class="active-users-updated"><x-icon name="clock" size="13" /><span>Diperbarui {{ now('Asia/Jakarta')->format('H:i') }} WIB · tiap menit</span></p>
    @else
        <p class="active-users-footnote">Informasi pengguna aktif belum tersedia.</p>
    @endif
    <p wire:offline class="active-users-footnote" role="status">Koneksi terputus. Daftar belum diperbarui.</p>
</section>
