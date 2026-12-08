<form id="budget-editor" wire:submit="save" class="campus-panel">
<h2>{{ $editing?'Edit transaksi':'Catat transaksi' }}</h2>
<x-campus.fields :form="$form" :fields="['title'=>['Judul','text',[],true],'type'=>['Jenis','select',['income'=>'Pemasukan','expense'=>'Pengeluaran'],true],'category'=>['Kategori','select',\App\Models\BudgetTransaction::CATEGORIES,true],'amount'=>['Nominal (rupiah bulat)','number',[],true],'occurred_on'=>['Tanggal','date',[],true]]"/>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan</button>
@if(isset($returnRoute))<a href="{{ route($returnRoute) }}">Batal</a>@else<button type="button" wire:click="resetForm">Batal</button>@endif
</div>
</form>
