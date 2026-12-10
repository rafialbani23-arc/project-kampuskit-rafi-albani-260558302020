<section class="campus-workspace campus-life campus-workspace--budget">
<x-campus.feedback :message="$message" />
<div class="campus-filters">
<div>
<label for="budget-month">Bulan</label>
<input id="budget-month" type="month" wire:model.live="month">
</div>
<div>
<label for="budget-category">Kategori</label>
<select id="budget-category" wire:model.live="category">
<option value="">Semua kategori</option>@foreach(\App\Models\BudgetTransaction::CATEGORIES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
</div>
</div>
<div class="academic-overview">@foreach(['Pemasukan'=>$totals->income,'Pengeluaran'=>$totals->expense,'Saldo bulan ini'=>$totals->income-$totals->expense,'Sisa anggaran'=>$budget===null?null:$budget-$totals->expense] as $label=>$value)<div class="campus-panel">
<p>{{ $label }}</p>
<strong class="campus-stat">{{ $value===null?'Belum ditetapkan':'Rp '.number_format($value,0,',','.') }}</strong>
</div>@endforeach</div>
<div class="campus-grid">
<section class="campus-panel">
<h2>Pengeluaran harian</h2>@if($chart->isEmpty())<p class="campus-empty">Belum ada pengeluaran pada bulan ini.</p>@else<svg class="campus-chart" viewBox="0 0 620 160" role="img" aria-label="Grafik pengeluaran harian. Data lengkap di bawah.">@foreach($chart as $i=>$day)<rect x="{{ $i*20 }}" y="{{ 140-(int)($day->total/max(1,$chart->max('total'))*120) }}" width="14" height="{{ (int)($day->total/max(1,$chart->max('total'))*120) }}" fill="currentColor">
<title>{{ $day->occurred_on->format('d/m') }}: Rp {{ number_format($day->total,0,',','.') }}</title>
</rect>@endforeach</svg>
<details>
<summary>Data grafik</summary>@foreach($chart as $day)<p>{{ $day->occurred_on->format('d/m') }} · Rp {{ number_format($day->total,0,',','.') }}</p>@endforeach</details>@endif
<div class="workspace-table-scroll" role="region" tabindex="0" aria-label="Daftar transaksi, dapat digeser pada layar kecil">
<table class="workspace-table budget-ledger"><caption>Transaksi bulan ini</caption><thead><tr><th scope="col">Tanggal</th><th scope="col">Transaksi</th><th scope="col">Jenis</th><th scope="col" class="numeric">Nominal</th><th scope="col"><span class="sr-only">Tindakan</span></th></tr></thead><tbody>
@forelse($rows as $row)<tr wire:key="transaction-{{ $row->id }}"><td><time datetime="{{ $row->occurred_on->toDateString() }}">{{ $row->occurred_on->format('d/m/Y') }}</time></td><td><strong>{{ $row->title }}</strong><span class="ledger-category">{{ \App\Models\BudgetTransaction::CATEGORIES[$row->category] }}</span></td><td><span class="ledger-kind {{ $row->type==='income'?'is-income':'' }}">{{ $row->type==='income'?'Masuk':'Keluar' }}</span></td><td class="numeric">Rp {{ number_format($row->amount,0,',','.') }}</td><td><div class="campus-actions"><a href="{{ route('campus.budget.edit', $row) }}" class="kk-edit-action">Edit</a><button type="button" wire:click="delete({{ $row->id }})" wire:confirm="Hapus transaksi ini?" wire:loading.attr="disabled">Hapus</button></div></td></tr>@empty<tr><td colspan="5" class="campus-empty">Tidak ada transaksi sesuai filter.</td></tr>@endforelse
</tbody></table></div>
<x-notes.pagination :notes="$rows" :livewire="true" />
</section>
<aside>
<form class="campus-panel" wire:submit="saveLimit">
<h2>Anggaran bulanan</h2>
<x-editor.field name="limit" label="Batas pengeluaran (rupiah)" wire:model="limit" type="number" :old-input="false"/>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan anggaran</button>
</div>
</form>
</aside>
</div>
</section>
