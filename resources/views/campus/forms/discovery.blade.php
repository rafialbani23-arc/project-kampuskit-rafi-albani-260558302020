<form id="discovery-editor" wire:submit="save" class="campus-panel">
<h2>{{ $editing?'Edit informasi':'Tambah informasi' }}</h2>
<x-campus.fields :fields="$fields" :form="$form"/>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan</button>
@if(isset($returnRoute))<a href="{{ route($returnRoute) }}">Batal</a>@else<button type="button" wire:click="resetForm">Batal</button>@endif
</div>
</form>
