<section class="campus-workspace campus-life campus-workspace--forum">
<x-campus.feedback :message="$message"/>
<form class="campus-filters" wire:submit="applySearch" role="search" aria-label="Pencarian diskusi">
<div>
<label for="forum-q">Cari diskusi</label>
<input id="forum-q" type="search" maxlength="120" placeholder="Judul atau isi diskusi…" wire:model.live.debounce.350ms="q">
</div>
<div>
<label for="forum-category">Kategori</label>
<select id="forum-category" wire:model.live="category">
<option value="">Semua</option>@foreach(\App\Models\ForumTopic::CATEGORIES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
</div>
<x-workspace.search-actions />
</form>
<p class="campus-search-results" role="status" aria-live="polite">{{ $rows->total() }} topik ditemukan</p>

<p class="campus-meta">Diskusi tersedia bagi pengguna login. Konten ditampilkan sebagai teks. Jangan membagikan data pribadi; kiriman dibatasi 10 per menit per akun.</p>
@if($topic)<section class="campus-panel campus-thread">
<h2>{{ $topic->title }}</h2><x-review-link type="topics" :record="$topic->id" />
<p class="campus-text">{{ $topic->body }}</p>
<button type="button" wire:click="closeTopic">Tutup diskusi</button>@foreach($replies as $r)<article class="campus-row" wire:key="reply-{{ $r->id }}">
<p class="campus-meta">{{ $r->user_id===auth()->id()?'Balasanmu':'Mahasiswa' }} · {{ $r->created_at->format('d/m/Y') }}</p>
<p class="campus-text">{{ $r->body }}</p><x-review-link type="replies" :record="$r->id" />@if($r->user_id===auth()->id())<div class="campus-actions">
<a href="{{ route('campus.forum.replies.edit', $r) }}" class="kk-edit-action">Edit balasan</a>
<button type="button" wire:click="deleteReply({{ $r->id }})" wire:confirm="Hapus balasan?">Hapus balasan</button>
</div>@endif</article>@endforeach<div class="campus-actions">@if(!$replies->onFirstPage())<button type="button" wire:click="previousPage('repliesPage')">Balasan sebelumnya</button>@endif @if($replies->hasMorePages())<button type="button" wire:click="nextPage('repliesPage')">Balasan berikutnya</button>@endif</div>
<form wire:submit="saveReply">
<x-editor.field name="reply" label="Balasan" type="textarea" wire:model="reply" :old-input="false" :value="$reply"/>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan balasan</button>
</div>
</form>
</section>@endif
<div class="campus-grid campus-grid--single">
<section class="campus-panel">
<h2>Topik diskusi</h2>@forelse($rows as $row)<article class="campus-row" wire:key="topic-{{ $row->id }}">
<h3>{{ $row->title }}</h3>
<p class="campus-meta">{{ \App\Models\ForumTopic::CATEGORIES[$row->category] }} · {{ $row->replies_count }} balasan</p>
<div class="campus-actions">
<button type="button" wire:click="open({{ $row->id }})">Buka diskusi</button>@if($row->user_id===auth()->id())<a href="{{ route('campus.forum.edit', $row) }}" class="kk-edit-action">Edit</a>
<button type="button" wire:click="delete({{ $row->id }})" wire:confirm="Hapus topik beserta seluruh balasannya?">Hapus</button>@endif</div>
</article>@empty<p class="campus-empty">Tidak ada topik yang cocok dengan pencarianmu.</p>@endforelse<x-notes.pagination :notes="$rows" :livewire="true"/>
</section>
</div>
</section>
