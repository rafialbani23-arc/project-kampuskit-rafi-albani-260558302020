<section class="campus-workspace campus-workspace--hotline">
<x-campus.feedback :message="$message"/>
<p class="contact-directory-help">Kontak baru hanya ditambahkan admin. Direktori kampus dapat dilihat mahasiswa; kontak pribadi hanya terlihat oleh pemiliknya. Periksa sumber dan wilayah layanan sebelum menelepon.</p>
<form class="campus-filters" wire:submit="applySearch" role="search" aria-label="Pencarian kontak">
<div>
<label for="contact-tab">Koleksi</label>
<select id="contact-tab" wire:model.live="tab">
<option value="mine">Kontak saya</option>
<option value="public">Direktori kampus</option>
</select>
</div>
<div>
<label for="contact-q">Cari kontak</label>
<input id="contact-q" type="search" maxlength="120" placeholder="Nama kontak…" wire:model.live.debounce.350ms="q">
</div>
<div>
<label for="contact-category">Kategori</label>
<select id="contact-category" wire:model.live="category">
<option value="">Semua</option>@foreach(\App\Models\EmergencyContact::CATEGORIES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
</div>
<x-workspace.search-actions />
</form>
<p class="campus-search-results" role="status" aria-live="polite">{{ $rows->total() }} kontak ditemukan</p>

<div class="campus-grid campus-grid--single">
<section class="campus-panel">
<h2>Direktori kontak</h2>@forelse($rows as $row)<article class="campus-row" wire:key="contact-{{ $row->id }}">
<h3>{{ $row->name }}</h3>
<p>{{ \App\Models\EmergencyContact::CATEGORIES[$row->category] }} · {{ $row->visibility==='private'?'Pribadi':'Kontak publik, periksa sumber layanan' }}</p>
<p class="campus-text">{{ $row->notes }}</p>
<div class="campus-actions">
<a class="notes-primary-button" href="tel:{{ $row->dialNumber() }}">Telepon {{ $row->phone }}</a>@if($row->source_url)<a href="{{ $row->source_url }}" target="_blank" rel="noopener noreferrer nofollow">Periksa sumber</a>@endif @can('manage-campus-record', $row)<a href="{{ route('campus.hotline.edit', $row) }}" class="kk-edit-action">Edit</a>
<button type="button" wire:click="delete({{ $row->id }})" wire:confirm="Hapus kontak ini?">Hapus</button>@endcan</div>
</article>@empty<p class="campus-empty">Belum ada kontak sesuai filter. Pilih Direktori kampus untuk melihat kontak yang dipublikasikan admin.</p>@endforelse<x-notes.pagination :notes="$rows" :livewire="true"/>
</section>
</div>
</section>
