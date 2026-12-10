<form id="forum-editor" wire:submit="save" class="campus-panel">
<h2>{{ $editing?'Edit topik':'Mulai diskusi' }}</h2>
<x-campus.fields :form="$form" :fields="['title'=>['Judul','text',[],true],'category'=>['Kategori','select',\App\Models\ForumTopic::CATEGORIES,true],'body'=>['Isi diskusi','textarea',[],true]]"/>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan topik</button>
@if(isset($returnRoute))<a href="{{ route($returnRoute) }}">Batal</a>@else<button type="button" wire:click="resetForm">Batal</button>@endif
</div>
</form>
