<section class="campus-workspace campus-workspace--settings">
<x-campus.feedback :message="$message"/>
<div class="campus-grid">
<div>
<form wire:submit="saveProfile" class="campus-panel">
<h2>Profil akun</h2>
<x-editor.field name="profile.name" label="Nama" wire:model="profile.name" :old-input="false" :value="$profile['name']"/>
<x-editor.field name="profile.email" label="Email" type="email" wire:model="profile.email" :old-input="false" :value="$profile['email']"/>
<p class="campus-meta">Perubahan email memerlukan password saat ini pada form di bawah. Tidak ada pesan email yang dikirim.</p>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan profil</button>
</div>
</form>
<form wire:submit="savePassword" class="campus-panel">
<h2>Password & keamanan</h2>
@if(app(\App\Support\SchemaReadiness::class)->column('users', 'two_factor_secret'))<p class="campus-meta">Autentikasi dua langkah menambahkan kode dari aplikasi autentikator setelah password.</p><a class="academic-secondary-button" href="{{ route('account.security.index') }}">Kelola autentikasi dua langkah</a>@endif
<div class="editor-field">
<label for="current-password">Password saat ini</label>
<input id="current-password" type="password" wire:model="currentPassword" autocomplete="current-password">
</div>
<div class="editor-field">
<label for="new-password">Password baru</label>
<input id="new-password" type="password" wire:model="newPassword" autocomplete="new-password">
</div>
<div class="editor-field">
<label for="new-password-confirm">Konfirmasi password baru</label>
<input id="new-password-confirm" type="password" wire:model="newPassword_confirmation" autocomplete="new-password">
</div>
<p class="campus-meta">Minimal 12 karakter dengan huruf dan angka. Password tidak disimpan sebagai teks biasa.</p>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Ubah password</button>
</div>
</form>
</div>
<form wire:submit="save" class="campus-panel">
<h2>Tampilan & privasi</h2>
<x-campus.fields :form="$form" :fields="['theme'=>['Tema','select',['light'=>'Light · warm cream','dark'=>'Dark · espresso'],true],'minutes_before'=>['Pengingat kelas sebelum mulai','select',[5=>'5 menit',10=>'10 menit',15=>'15 menit',30=>'30 menit',60=>'60 menit'],true]]"/>
<div class="campus-fields">
<label>
<input type="checkbox" wire:model="form.schedule_notifications"> Pengingat kelas</label>
<label>
<input type="checkbox" wire:model="form.event_notifications"> Pengingat event yang disimpan</label>
<label>
<input type="checkbox" wire:model="form.share_contact"> Bagikan kontak penjual pada listing yang juga telah diberi persetujuan</label>
</div>
<p class="campus-meta">Kontak tidak dibagikan secara default. Catatan private dan kontak pribadi tetap mengikuti privasi masing-masing record. Notifikasi deadline tugas existing tetap aktif.</p>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan preferensi</button>
</div>
</form>
</div>
@if(app(\App\Support\SchemaReadiness::class)->table('review_requests'))
<section class="campus-panel settings-support"><h2>Koreksi data & laporan</h2><p class="campus-meta">Lihat tanggapan admin atas koreksi nilai, semester, atau laporan konten yang kamu kirim. Ajukan koreksi langsung dari detail data yang bermasalah.</p><a class="academic-secondary-button" href="{{ route('reviews.index') }}">Lihat pengajuan dan tanggapan</a></section>
@endif
</section>
