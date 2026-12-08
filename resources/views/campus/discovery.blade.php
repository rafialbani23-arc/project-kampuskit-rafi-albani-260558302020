<section class="campus-workspace campus-life campus-workspace--discovery" data-collection="{{ array_key_exists('starts_at',$form) ? 'events' : 'opportunities' }}">
<x-campus.feedback :message="$message"/>
<form wire:submit="applySearch" class="campus-filters" role="search">
<div>
<label for="discovery-q">Cari katalog</label>
<input id="discovery-q" wire:model.live.debounce.350ms="q" type="search" maxlength="120" placeholder="Judul atau deskripsi peluang…">
</div>
<div>
<label for="discovery-type">Kategori</label>
<select id="discovery-type" wire:model.live="category">
<option value="">Semua</option>@foreach($types as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
</div>
<div class="discovery-filter-toolbar">
    <label for="discovery-saved" class="discovery-saved-filter" title="Hanya tampilkan informasi yang kamu simpan">
        <input id="discovery-saved" type="checkbox" wire:model.live="savedOnly">
        <span>Koleksi saya</span>
    </label>
    <x-workspace.search-actions />
</div>
</form>
<p class="campus-meta">@if(array_key_exists('starts_at',$form))Status tertarik atau akan mengikuti mengaktifkan pengingat dalam 24 jam sebelum kegiatan, jika notifikasi event diaktifkan.@endif Katalog dikelola admin kampus. Periksa sumber dan persyaratan sebelum mendaftar.</p>
<div class="campus-grid campus-grid--single">
<div class="campus-panel">@if($detail)<section class="campus-panel campus-detail-panel">
<h2>{{ $detail->title }}</h2>
<p>{{ $detail->organization ?? '' }} · {{ $detail->location ?? '' }}</p>@if($detail->starts_at)<p>Mulai {{ $detail->starts_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>@endif<p class="campus-text">{{ $detail->description }}</p>@if($detail->url)<a href="{{ $detail->url }}" target="_blank" rel="noopener noreferrer nofollow">Buka sumber eksternal</a>@endif<button type="button" wire:click="closeDetail">Tutup detail</button>
</section>@endif
<p role="status">{{ $rows->total() }} informasi ditemukan</p>
<div class="campus-list">@forelse($rows as $row)<article class="campus-row" wire:key="discovery-{{ $row->id }}">@if($row->starts_at)<p class="event-date">
<time datetime="{{ $row->starts_at->toIso8601String() }}">
<strong>{{ $row->starts_at->copy()->timezone('Asia/Jakarta')->format('d') }}</strong>
<span>{{ $row->starts_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('M Y') }}</span>
</time>
</p>@endif<h3>{{ $row->title }}</h3>
<p>{{ $row->organization }} · {{ $row->location }}</p>
<p class="campus-meta">{{ $row->deadline ? 'Deadline '.$row->deadline->format('d/m/Y') : 'Tanpa deadline' }} @if($row->deadline && $row->deadline->toDateString()<now('Asia/Jakarta')->toDateString()) · Deadline terlewat @endif</p>
<div class="campus-actions">
<button type="button" wire:click="detail({{ $row->id }})">Detail</button>@can('manage-campus-record', $row)<a href="{{ route('campus.' . (array_key_exists('starts_at', $form) ? 'events' : 'opportunities') . '.edit', $row) }}" class="kk-edit-action">Edit</a>
<button type="button" wire:click="delete({{ $row->id }})" wire:confirm="Hapus informasi ini?" wire:loading.attr="disabled">Hapus</button>@endcan</div>
<label class="campus-meta" for="mark-{{ $row->id }}">Status saya</label>
<select id="mark-{{ $row->id }}" class="academic-secondary-button" wire:change="mark({{ $row->id }}, $event.target.value)">
<option value="">Belum disimpan</option>@foreach($statuses as $key=>$label)<option value="{{ $key }}" @selected($row->marks->first()?->status===$key)>{{ $label }}</option>@endforeach</select>
</article>@empty<p class="campus-empty">Tidak ada informasi yang cocok. Ubah filter atau periksa kembali nanti.</p>@endforelse</div>
<x-notes.pagination :notes="$rows" :livewire="true"/>
</div>
</div>
</section>
