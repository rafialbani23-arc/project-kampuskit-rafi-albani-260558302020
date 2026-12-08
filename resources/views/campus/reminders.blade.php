<section class="campus-workspace campus-workspace--reminders">
<x-campus.feedback :message="$message"/>
<div class="campus-grid">
<div class="campus-panel">
<h2>Kelas mingguan</h2>
<p class="campus-meta">Waktu Asia/Jakarta. Pengingat hanya dibuat sebelum kelas dimulai, satu kali per pertemuan. Tidak ada email atau pesan eksternal.</p>@forelse($schedules as $row)<article class="campus-row">
<h3>{{ $row->course_name }}</h3>
<p>{{ \App\Models\Schedule::DAYS[$row->day_of_week] }} · {{ substr($row->start_time,0,5) }}–{{ substr($row->end_time,0,5) }} WIB</p>
<a href="{{ route('schedules.show',$row) }}">Detail jadwal</a>
</article>@empty<p class="campus-empty">Belum ada kelas. Tambahkan melalui Jadwal Kuliah.</p>@endforelse<a class="notes-back-link" href="{{ route('notifications.index') }}">Buka Notification Center</a>
</div>
<form wire:submit="save" class="campus-panel">
<h2>Preferensi pengingat</h2>
<label>
<input type="checkbox" wire:model="form.schedule_notifications"> Aktifkan pengingat kelas</label>
<x-campus.fields :form="$form" :fields="['minutes_before'=>['Ingatkan sebelum kelas','select',[5=>'5 menit',10=>'10 menit',15=>'15 menit',30=>'30 menit',60=>'60 menit'],true]]"/>
<div class="campus-actions">
<button class="notes-primary-button" wire:loading.attr="disabled">Simpan</button>
<button type="button" wire:click="sync" wire:loading.attr="disabled">Periksa sekarang</button>
</div>
<p class="campus-meta">Pengingat diperiksa berkala ketika layanan pengingat aktif. Pemeriksaan manual tidak mengubah jadwal kelas.</p>
</form>
</div>
</section>
