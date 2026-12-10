# Tahap 8.2 — daftar, pencarian dan filter tugas

## Audit dan batas migrasi

Route GET /tasks, TaskController, CRUD, policy, Task model, resource JSON, endpoint PATCH status, middleware sinkronisasi notifikasi dan seluruh validasi backend existing dipertahankan. Controller masih menyiapkan snapshot seluruh tugas pemilik untuk statistik/card Alpine, sehingga kontrak view dan link CRUD tidak berubah. Tidak ada migrasi database atau dependency baru.

Risiko utama adalah Livewire memorphing DOM yang sedang dikelola `x-for` Alpine atau sedang dipakai drag-and-drop. Solusi: `TaskFilters` hanya memiliki subtree filter, jumlah hasil, error, dan fallback noscript. Board serta statistik merupakan sibling **di luar root komponen**, tetap dikelola Alpine. Board diberi wire:ignore sebagai batas eksplisit defensif. Tidak ada migrasi drag-and-drop ke Livewire.

## Daftar hasil dari server

TaskFilters membaca relasi tasks dari authenticated user pada **setiap** render/hydration dan mengotorisasi viewAny. Query menggabungkan pencarian judul/deskripsi (perilaku existing dipertahankan), status, prioritas, dan filter deadline. Search menggunakan debounce 350ms. LIKE memakai binding serta escape literal %, _ dan backslash. Status/prioritas/deadline divalidasi allowlist sebelum digunakan. Input invalid menghasilkan error dan daftar kosong, tidak diteruskan ke query filter.

Urutan memakai scope OrderedByDeadline existing: deadline terdekat, null terakhir, ID untuk seri. Perbandingan deadline memakai whereDate dan tanggal Asia/Jakarta untuk menangani nilai date yang tersimpan dengan bagian waktu. Grade/akademik dan fitur lain tidak diubah.

Server mengirim event `task-filter-results` berisi IDs terurut, kriteria, tanggal, dan revision. Alpine memakai IDs tersebut sebagai sumber keanggotaan card yang tampil; tidak menjalankan pencarian/filter lokal pada mode baru. Payload card/action tetap snapshot TaskResource existing. Fallback daftar server disediakan tanpa JavaScript; filter interaktif/board memerlukan JS seperti sebelumnya.

## Drag-and-drop dan race

PATCH status, CSRF, authorization, dan rollback tetap melalui fungsi kanban.moveTask existing. Card hanya berubah setelah konfirmasi JSON valid. Setelah sukses, revision client bertambah dan event meminta `$wire.synchronize(revision)`. Ini hanya membaca ulang hasil filter, tidak mengubah tugas. Revision merupakan property Locked; synchronize menerima nilai bounded dan monotonic. Respons dengan revision lama atau kriteria yang tidak sesuai input terbaru diabaikan.

Saat input berubah, board sementara inert dan indikator Memperbarui daftar tugas tampil. Filter diblokir ketika PATCH status sedang pending. Status baru tidak bisa dikirim ketika filter sedang berubah. Board/kolom/statistik tetap merupakan state Alpine yang sama, tidak diremount.

Interceptor Livewire 4 hanya untuk nama komponen task-filters memantau start/finish/HTTP error/network failure. Loading dilepas dan pesan retry ditampilkan bila request gagal; tombol Muat ulang filter atau reload halaman dapat memulihkan daftar. Jika filter gagal, snapshot daftar sebelumnya tetap ada dengan pesan bahwa daftar belum diperbarui. Statistik tetap menghitung semua tugas, bukan hasil filter.

## Alpine dan aset

Halaman /tasks sekarang opt-in Livewire pada layout. Entry `livewire-demo.js` dipakai bersama oleh tugas dan demo (nama lama dipertahankan agar tidak mengubah kontrak entry tahap 8.1); memakai Alpine bawaan Livewire, registerAlpine, lalu Livewire.start sekali. Halaman non-Livewire tetap memakai app.js dan Alpine npm. Automatic injection tetap false. Tidak ada dua bundle Alpine pada satu halaman, tidak ada wire:navigate yang ditambahkan.

## Keamanan dan keterbatasan

Filter tidak menerima user_id, tidak memiliki aksi CRUD, dan tidak menyimpan hasil. Auth dicek ulang saat hydration; data user lain tidak dikirim. Update status dan delete tetap memiliki policy pemilik dan CSRF existing. Scope query tidak dibentuk dari nama kolom input pengguna. Payload revisi hanya untuk sinkronisasi UI dan tidak memengaruhi ownership/query.

Tahap ini tidak memperkenalkan realtime lintas tab: card snapshot awal tetap dimiliki Alpine. Tugas baru/edit/delete dari tab lain memerlukan reload halaman, sebagaimana board sebelumnya. CRUD dari halaman yang sama tetap menavigasi route existing sehingga snapshot diperbarui secara normal. Backend filter memakai SQLite LIKE; perilaku case-insensitive mengikuti collation SQLite yang tersedia.

## Pengujian dan manual

Tests mencakup scoped search, kombinasi filter, semua kategori deadline, literal LIKE, validasi, default sorting/null/ties, empty state, auth saat hydration, user switching, revision tampering, refresh setelah PATCH sukses, query count/read-only, dan error/race pada bridge JS. Pada 30 tugas, perubahan filter menggunakan dua query tasks (count seluruh tugas + daftar hasil), tanpa query per card.

Manual: login → Manajemen Tugas; ketik pencarian cepat, pilih filter status/prioritas/deadline dan reset. Dengan filter To-Do aktif, pindahkan card ke Done; card harus hilang dari hasil To-Do setelah refresh, statistik total tetap. Uji status select lewat keyboard/touch, kegagalan PATCH (card tetap), jaringan offline saat filter, tombol retry, dark mode dan mobile. Uji notifikasi deadline dan navigasi tambah/edit/hapus melalui route existing. Browser end-to-end/console perlu verifikasi langsung setelah akses browser tersedia.
