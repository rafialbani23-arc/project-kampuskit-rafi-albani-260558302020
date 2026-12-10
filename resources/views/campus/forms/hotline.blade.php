<form id="hotline-editor" class="campus-panel" wire:submit="save">
<h2>{{ $editing?'Edit kontak':'Simpan kontak' }}</h2>
<x-campus.fields :form="$form" :fields="['name'=>['Nama layanan / kontak','text',[],true],'category'=>['Kategori','select',\App\Models\EmergencyContact::CATEGORIES,true],'phone'=>['Nomor telepon','tel',[],true],'visibility'=>['Privasi','select',(auth()->user()->isAdmin() ? ['private'=>'Pribadi','public'=>'Direktori kampus'] : ['private'=>'Pribadi']),true],'notes'=>['Wilayah dan keterangan','textarea'],'source_url'=>['Sumber yang dapat diperiksa','url']]"/>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan kontak</button>
@if(isset($returnRoute))<a href="{{ route($returnRoute) }}">Batal</a>@else<button type="button" wire:click="resetForm">Batal</button>@endif
</div>
</form>
