<section class="campus-workspace campus-life campus-workspace--marketplace">
<x-campus.feedback :message="$message"/>
<form class="campus-filters" wire:submit="applySearch" role="search" aria-label="Pencarian barang">
<div>
<label for="market-q">Cari barang</label>
<input id="market-q" type="search" maxlength="120" placeholder="Nama barang…" wire:model.live.debounce.350ms="q">
</div>
<div>
<label for="market-cat">Kategori</label>
<select id="market-cat" wire:model.live="category">
<option value="">Semua</option>@foreach(\App\Models\MarketListing::CATEGORIES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
</div>
<div>
<label for="market-status">Status</label>
<select id="market-status" wire:model.live="status">
<option value="">Semua</option>
<option value="available">Tersedia</option>
<option value="sold">Terjual</option>
</select>
</div>
<div>
<label for="market-price">Harga maksimum</label>
<input id="market-price" type="number" wire:model.live.debounce.350ms="maxPrice">
</div>
<x-workspace.search-actions />
</form>
<p class="campus-search-results" role="status" aria-live="polite">{{ $rows->total() }} barang ditemukan</p>

<p class="campus-meta">Kontak dibuka atas persetujuan penjual. Tidak ada pembayaran atau chat di KampusKit.</p>
@if($contact)<section class="campus-panel" aria-live="polite">
<h2>Kontak penjual · {{ $contact->title }}</h2>
<p>{{ $contact->contact_value }}</p>
<p class="campus-meta">Kontak ditampilkan atas persetujuan penjual. Verifikasi barang sebelum transaksi.</p>
</section>@endif
<div class="campus-grid">
<div class="campus-panel">
<div class="campus-list">@forelse($rows as $row)<article class="campus-row" wire:key="listing-{{ $row->id }}">@if($row->image_path)<img class="campus-image" src="{{ route('campus.market-image',$row) }}" alt="{{ $row->title }}" loading="lazy">@else<div class="market-image-empty">
<span>{{ \App\Models\MarketListing::CATEGORIES[$row->category] }}</span>
<p>Tanpa foto</p>
</div>@endif<h2>{{ $row->title }}</h2><x-review-link type="marketplace" :record="$row->id" />
<p class="market-price-line"><strong>Rp {{ number_format($row->price,0,',','.') }}</strong><span>{{ $row->status==='sold'?'Terjual':'Tersedia' }}</span></p>
<div class="market-description" x-data="{ expanded: false }">
@if(mb_strlen($row->description) > 180)
<p class="campus-text" x-show="!expanded">{{ \Illuminate\Support\Str::limit($row->description, 180) }}</p>
<p class="campus-text" id="listing-description-{{ $row->id }}" x-cloak x-show="expanded">{{ $row->description }}</p>
<button type="button" class="market-description-toggle" @click="expanded = !expanded" :aria-expanded="expanded" aria-controls="listing-description-{{ $row->id }}" x-text="expanded ? 'Ringkas' : 'Selengkapnya'">Selengkapnya</button>
@else
<p class="campus-text">{{ $row->description }}</p>
@endif
</div>
<div class="campus-actions">
<button type="button" wire:click="revealContact({{ $row->id }})" wire:loading.attr="disabled">Lihat kontak</button>@if($row->user_id===auth()->id())<a href="{{ route('campus.marketplace.edit', $row) }}" class="kk-edit-action">Edit</a>
<button type="button" wire:click="sold({{ $row->id }})">Tandai terjual</button>
<button type="button" wire:click="delete({{ $row->id }})" wire:confirm="Hapus listing dan gambarnya?" wire:loading.attr="disabled">Hapus</button>@endif</div>
</article>@empty<p class="campus-empty">Tidak ada barang yang cocok. Coba kategori atau kata lain.</p>@endforelse</div>
<x-notes.pagination :notes="$rows" :livewire="true"/>
</div>

</div>
</section>
