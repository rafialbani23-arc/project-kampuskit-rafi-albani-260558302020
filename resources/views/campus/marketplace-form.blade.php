<section class="campus-workspace campus-workspace--marketplace">
<x-campus.feedback :message="$message"/>
<form id="marketplace-editor" class="campus-panel" wire:submit="save">
<h2>{{ $editing?'Edit barang':'Jual barang' }}</h2>
<x-campus.fields :form="$form" :fields="['title'=>['Nama barang','text',[],true],'description'=>['Deskripsi','textarea',[],true],'category'=>['Kategori','select',\App\Models\MarketListing::CATEGORIES,true],'price'=>['Harga (rupiah)','number',[],true],'status'=>['Status','select',['available'=>'Tersedia','sold'=>'Terjual'],true],'contact_type'=>['Jenis kontak','select',['email'=>'Email','phone'=>'Telepon'],true],'contact_value'=>['Kontak penjual','text',[],true]]"/>
<div class="editor-field market-photo-field">
<label for="market-photo">Gambar barang</label>
<p id="market-photo-help" class="campus-meta">JPEG, PNG, atau WebP. Maksimal 2 MB dan 3000px.</p>
<input id="market-photo" aria-describedby="market-photo-help" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp">@error('photo')<p role="alert">{{ $message }}</p>@enderror</div>
<label class="market-contact-consent">
<input type="checkbox" wire:model="form.allow_contact"> Izinkan kontak listing ini dibuka oleh pengguna login</label>
<p class="campus-meta">Persetujuan global “Bagikan kontak penjual” pada Pengaturan juga harus aktif. Gambar disimpan privat dan hanya tersedia untuk pengguna login.</p>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan</button>
<a href="{{ route('campus.marketplace') }}">Batal</a>
</div>
</form>
</section>
