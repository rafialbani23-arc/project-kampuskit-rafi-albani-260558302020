# Aktivasi moderasi dan penyempurnaan pencarian

Tanggal: 7 Desember 2026, Asia/Jakarta.

## Aktivasi development

Persetujuan pengguna: mengaktifkan fitur tertunda dan membuat seluruh kolom pencarian berfungsi dengan Enter.

- Environment aplikasi diperiksa: `local`, koneksi SQLite, database `/Users/rafialbani/Herd/kampuskit/database/database.sqlite`.
- Foreign key pada koneksi Laravel aktif.
- Hanya dua migration tertunda ditemukan dan diterapkan menggunakan `php artisan migrate --force`, batch **11**:
  - `2026_12_07_100000_add_account_security_and_moderation_fields`
  - `2026_12_07_100001_create_review_requests_table`
- Tidak ada migration tersisa, seeder, atau perintah penghapusan database yang dijalankan.
- Kolom `moderated_at` pada notes/market_listings/forum_topics/forum_replies tersedia; `review_requests` dan kolom pendaftaran 2FA tersedia.
- Pendaftaran 2FA tersedia bagi pemilik akun; tidak ada kredensial dibuat/diubah atau kewajiban 2FA/verifikasi email yang diubah otomatis. Pengiriman email bergantung pada konfigurasi layanan email.

## Backup dan integritas data

Backup: `/Users/rafialbani/Herd/kampuskit/storage/app/backups/kampuskit-before-moderation-activation-20261207-180443.sqlite`.

Dibuat menggunakan SQLite Backup API agar konsisten, bukan sekadar menyalin file aktif. Backup dibuka ulang dan lolos `integrity_check` serta `foreign_key_check`; izin file 0600 dan direktori backup 0700, diabaikan Git.

Seluruh isi kolom existing dibandingkan dengan hash record terurut dari snapshot backup, bukan hanya jumlah. Sebanyak 26 tabel existing identik setelah mengabaikan tabel migration dan sesi browser. Tabel sessions berubah karena aktivitas browser yang tetap berjalan (jumlah tetap 1). Data pengguna, tugas, jadwal, catatan, transaksi, kontak, publikasi, rating, audit, dan notifikasi tidak berubah. Kolom baru diisi null; review_requests kosong setelah migration.

Contoh jumlah sebelum/sesudah: users 3/3, tasks 8/8, schedules 3/3, notes 1/1, notifications 20/20, market_listings 1/1, forum_topics 1/1, academic_audit_logs 1/1.

## Perilaku pencarian

- Tugas: Enter/tombol Cari memakai pengiriman Livewire agar query yang masih dalam debounce ikut dikirim, mempertahankan isolasi Kanban Alpine.
- Jadwal dan catatan: action pencarian mengembalikan pagination ke halaman pertama.
- Marketplace, forum, kontak, magang/beasiswa, dan event: form pencarian semantik, action Enter, tombol Cari/Reset, indikator proses, validasi, jumlah hasil, dan hasil kosong.
- Pencarian akun, mahasiswa, penugasan, serta moderasi tetap menggunakan GET, mendukung Enter dan parameter pagination.
- Search menu topbar tetap mencari navigasi; kolom pada setiap modul mencari data modul sesuai izin pengguna.
- Query dan filter tetap dibatasi validasi, ownership, visibility, dan moderasi. Karakter `%`/`_` tetap literal.

Bug tambahan dari browser diperbaiki: jumlah hasil jadwal kembali ke seluruh kelas setelah DOM morphing, sementara kartu sudah tersaring. Presentasi Alpine kini membaca filter langsung dari state Livewire melalui callback `getFilters`, sehingga hasil, jumlah per hari, dan empty state mengikuti sumber yang sama.

## File pada tahap ini

- `app/Livewire/Concerns/AppliesSearch.php` (baru): action pencarian dengan reset pagination.
- `app/Livewire/Campus/{Discovery,Marketplace,Forum,Hotline}.php`: reuse action, reset filter, dan pembersihan error pencarian yang sudah diperbaiki.
- `app/Livewire/WorkspaceIndex.php`: reuse action pencarian.
- `resources/views/components/workspace/search-actions.blade.php` (baru).
- `resources/views/campus/{discovery,marketplace,forum,hotline}.blade.php`.
- `resources/views/livewire/resources/{notes,schedules}-index.blade.php`.
- `resources/views/livewire/task-filters.blade.php`.
- `resources/js/weekly-schedule.js` dan `resources/css/app.css`.
- `tests/Feature/WorkspaceSearchTest.php` (baru), `tests/Feature/LivewireFinalQaTest.php`, dan `tests/JavaScript/weekly-schedule.test.mjs`.
- Tidak membuat migration/dependency baru; menerapkan dua migration yang sudah tersedia.

## Pengujian

- Laravel: **864 tes, 5808 assertions lulus**, SQLite testing in-memory.
- JavaScript: **124 tes lulus**.
- Production build: berhasil.
- Composer platform requirements: lulus.
- `git diff --check`: lulus.
- Browser menggunakan server sementara dan database sintetis `/tmp/kampuskit-two-role-browser.sqlite`, bukan development.
- Diverifikasi melalui UI: pencarian dan reset marketplace, Enter pada Kanban, pencarian/hasil kosong/reset jadwal setelah respons selesai, penyembunyian serta pemulihan catatan sintetis, mobile 375px tanpa horizontal overflow, light/dark mode. Tidak ditemukan error console selama alur yang diperiksa.
- Server dan tab pengujian ditutup setelah selesai.

## Batas verifikasi

Semua kolom dicakup pengujian server/markup; interaksi browser langsung diprioritaskan pada alur di atas. Safari pengguna, keyboard virtual perangkat fisik, pengiriman email nyata, serta pendaftaran 2FA pengguna belum diuji secara langsung. Tidak menyembunyikan konten development sebagai uji coba.
