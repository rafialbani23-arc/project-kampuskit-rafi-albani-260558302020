# Revisi admin dan mahasiswa KampusKit

Pembaruan lanjutan 7 Desember 2026: penambahan tugas, jadwal, dan kontak kini hanya untuk admin; utility akun dipindahkan dari sidebar ke Pengaturan. Lihat [perbaikan akses dan sidebar](student-creation-sidebar-fix.md) untuk hasil pengujian terbaru.

Status pada 7 Desember 2026: implementasi kode dan pengujian selesai. Aktivasi dua migration baru pada database development menunggu persetujuan. Tidak ada perubahan data development selama pengerjaan.

## Pembagian tanggung jawab

KampusKit menawarkan tepat dua peran: `admin` dan `user` (Mahasiswa). Peran tidak dapat dipilih melalui login, registrasi, atau profil. Login tetap bersama di `/login`; tujuan default admin adalah `/admin`, mahasiswa `/dashboard`. Link login admin lama tetap diarahkan ke login bersama.

- Admin mengelola akun, data akademik resmi, penugasan resmi, publikasi kampus, moderasi, dan tanggapan pengajuan.
- Mahasiswa membaca rekam akademik sendiri dan memperbarui progres tugas resmi. Isi/deadline tugas resmi tetap dikelola admin.
- Tugas pribadi, jadwal pribadi, catatan private, anggaran, dan kontak pribadi tetap mengikuti ownership. Admin tidak mendapat bypass untuk membaca data pribadi pengguna lain.
- Mahasiswa tetap dapat menulis catatan, berdiskusi, dan menjual barang miliknya. Konten publik dapat dilaporkan dan dimoderasi.
- Peran lama `academic_staff` dihapus dari daftar pilihan dan kewenangan administrasi. Tidak ada promosi atau konversi akun otomatis. Database development yang diperiksa memang hanya berisi admin dan mahasiswa. Nilai peran lama/tidak dikenal tidak memperoleh izin admin; bila ditemukan pada instalasi lain, admin perlu meninjaunya secara eksplisit.

Sidebar administrasi memuat pengelolaan mahasiswa, penugasan, pengajuan, moderasi, riwayat, dan publikasi. Sidebar workspace pribadi mempertahankan fitur produktivitas. Admin dapat berpindah dengan tautan Workspace pribadi/Panel admin. Logo dan breadcrumb mengikuti konteks area melalui satu helper bersama. Warna, dark mode, dan perilaku drawer tetap menggunakan komponen existing.

## Keamanan akun

Laravel Fortify 1.44.0 dipasang khusus untuk tindakan TOTP, QR, enkripsi secret, dan kode pemulihan. Route otomatis Fortify dinonaktifkan agar tidak mengganti route authentication existing. Passkeys merupakan dependency transitif Fortify versi ini; fiturnya tidak diaktifkan dan tidak ada migration passkey.

- Pengaturan TOTP memerlukan password saat ini, jendela setup terbatas, serta konfirmasi kode sebelum dianggap aktif.
- Setelah TOTP aktif, login memerlukan verifikasi faktor kedua. Pemeriksaan berlaku pada request web dan update Livewire, bukan sekadar menu yang disembunyikan.
- Secret dan recovery codes disimpan terenkripsi, dikecualikan dari serialisasi model, dan hanya ditampilkan dalam jendela setup/pemulihan yang diizinkan. Halaman sensitif memakai `Cache-Control: no-store`.
- Recovery code yang digunakan diganti, sehingga kode lama tidak dapat dipakai lagi. Percobaan verifikasi dibatasi per akun dan endpoint.
- Mengetahui password saja tidak dapat digunakan untuk membaca recovery codes, mengganti secret yang sudah aktif, atau mematikan TOTP pada sesi yang belum lolos faktor kedua.
- Perubahan peran merotasi remember token, menghapus sesi database akun terkait, dan dicatat dalam transaksi yang sama dengan perubahan. Fingerprint password/email/peran memutus sesi lama setelah identitas/akses berubah, termasuk untuk session driver lain pada sesi login baru.
- Perintah server `kampuskit:make-admin` tetap tersedia untuk operator server. Promosi kini juga diaudit dan merotasi token/sesi. Perintah itu tidak dijalankan terhadap akun development selama pekerjaan ini.
- Verifikasi email memakai kontrak Laravel, tautan bertanda tangan, pemeriksaan penerima, dan pembatasan kirim ulang. Pemulihan password memakai password broker Laravel; respons permintaan tautan tidak mengungkap apakah email terdaftar. Reset password tidak mematikan TOTP.
- Tidak ada password, OTP, atau recovery code yang disimpan sebagai old input validasi.

Konfigurasi `security.require_verified_email` dan `security.require_admin_two_factor` otomatis bernilai wajib pada environment production, dan tidak wajib pada local/testing. TOTP yang sudah diaktifkan tetap wajib dilalui pada seluruh environment. Sebelum production, siapkan layanan email, HTTPS, `APP_DEBUG=false`, dan cookie sesi aman. Mailer log/array pada local dijelaskan sebagai mode lokal, bukan klaim email sudah dikirim ke kotak masuk. Tidak ada email eksternal yang dikirim dalam pengujian ini.

Referensi implementasi: [Laravel Fortify](https://laravel.com/docs/13.x/fortify) dan [Email Verification](https://laravel.com/docs/13.x/verification).

## Koreksi akademik dan laporan konten

Route `/requests` menampilkan pengajuan pengguna sendiri. Pengajuan baru berasal dari tautan pada detail semester/mata kuliah atau konten publik; pengguna tidak diberi input bebas untuk memilih ID pengguna lain.

- Koreksi semester/mata kuliah hanya dapat diajukan untuk data mahasiswa pemohon sendiri.
- Laporan catatan hanya menerima catatan public yang dapat diakses. Private notes tidak dapat dibuka melalui formulir laporan atau moderasi, termasuk oleh admin.
- Pengajuan menyimpan penjelasan, status, dan identitas subjek; tidak mengubah grade, SKS, IP, atau IPK.
- Satu pengajuan pending per pengguna, jenis, dan subjek dijaga dengan unique partial index SQLite. Pengiriman ulang tidak menciptakan antrean duplikat.
- Admin meninjau melalui `/admin/reviews`, memeriksa data terkait, lalu memberi tanggapan selesai/ditolak. Perubahan nilai atau tindakan moderasi dilakukan melalui alur existing, bukan otomatis akibat status pengajuan.
- Respons, audit, dan notifikasi database disimpan atomik. Pengajuan yang sudah ditinjau tidak dapat ditimpa oleh respons kedua.
- Pengirim menerima notifikasi dalam aplikasi dengan tautan ke pengajuannya sendiri. Tidak ada email/WhatsApp dari alur pengajuan.
- Daftar memakai pagination, filter allowlist, dan urutan ID deterministik. Halaman HTTP menggunakan pagination native secara eksplisit agar tidak berubah menjadi tombol Livewire tanpa komponen induk.

## Moderasi yang dapat dipulihkan

Endpoint DELETE moderasi existing dipertahankan, tetapi tindakannya kini menyembunyikan konten. Endpoint restore disediakan di area admin. Tidak ada penghapusan permanen melalui moderasi.

`moderated_at` menjadi penanda terpusat pada notes, marketplace, topik, dan balasan. Scope model menyaring konten pada daftar, pencarian, route binding, rating, kontak penjual, gambar, dan render Livewire. Balasan dari topik tersembunyi ikut tidak tersedia; pulihkan topik terlebih dahulu sebelum mengakses moderasi balasannya.

Isi, rating, ownership, dan lampiran tidak dihapus saat disembunyikan. Alasan hide/restore wajib dan tindakan dicatat. Request berulang dengan keadaan yang sama tidak menggandakan audit. Owner tidak dapat melewati moderasi dengan membuka editor atau mengganti visibility. Penghapusan oleh pemilik pada fitur existing tetap memakai kewenangan dan konfirmasi semula; perubahan ini khusus tindakan moderasi admin.

Sebelum menghapus semester, admin kini melihat jumlah mata kuliah dan SKS yang terdampak, serta penjelasan bahwa IPK akan dihitung ulang. Rumus GPA dan simulator tidak diubah.

## Perbaikan integrasi yang ditemukan

Jumlah/preview notifikasi sebelumnya hanya dibagikan oleh middleware pada sebagian route. Akibatnya header akademik, pengajuan, dan beberapa halaman admin dapat menampilkan nol walaupun ada notifikasi.

Data header kini berasal dari view composer komponen topbar dan selalu dibatasi pengguna saat ini. Middleware deadline tetap memakai service sinkronisasi existing; hanya tanggung jawab presentasi yang dipindahkan. Regresi mencakup angka lintas halaman dan pergantian pengguna agar preview tidak bocor.

## Migration yang belum diterapkan pada development

1. `2026_12_07_100000_add_account_security_and_moderation_fields.php`: menambahkan tiga kolom keamanan nullable pada users, serta `moderated_at` nullable ber-index pada notes, market_listings, forum_topics, dan forum_replies. Tidak mengubah peran, password, atau konten existing.
2. `2026_12_07_100001_create_review_requests_table.php`: tabel pengajuan dengan requester FK cascade, reviewer FK nullable/nullOnDelete, jenis/subjek, penjelasan, status, tanggapan, waktu review, timestamps, index daftar, dan unique index untuk pengajuan pending.

Tepat dua migration ini berstatus Pending. Tidak ada migration development, seeder, fresh, reset, wipe, atau rollback development yang dijalankan. Sebelum penerapan, ulangi pemeriksaan pending, buat backup SQLite konsisten yang dapat dibaca, lalu terapkan hanya dua file yang disetujui. Verifikasi kembali seluruh isi tabel lama dan struktur baru.

Selama pending, halaman pengajuan/keamanan menampilkan penjelasan yang jujur. Tautan pengajuan baru dinonaktifkan dengan keterangan pembaruan; aksi hide/restore menolak secara aman. CRUD existing tetap dapat berjalan karena introspeksi schema mencegah query terhadap kolom yang belum tersedia.

## File utama

- `app/Models/User.php`, model ReviewRequest, empat model konten dan trait `Models/Concerns/ModeratedContent.php`.
- `app/Http/Middleware/EnsureAccountSecurity.php`, middleware sinkronisasi deadline, AppServiceProvider, dan bootstrap/app.php.
- Controller authentication/security/recovery, ReviewRequestController, Admin/ReviewController, Admin/ModerationController, Admin/UserController, serta perintah MakeAdmin.
- `app/Http/Requests/StoreReviewRequest.php`, `app/Services/ReviewSubjects.php`, `app/Notifications/ReviewRequestUpdated.php`, `app/Support/{SchemaReadiness,WorkspaceContext}.php`.
- `routes/security.php`, `routes/reviews.php`, routes admin/web, `config/security.php`, `config/fortify.php`, composer.json/lock.
- Views auth/security/recovery, reviews, admin/reviews/moderation, sidebar/brand/topbar, tautan pada detail akademik/catatan/forum/marketplace, dan komponen review-link.
- `resources/css/app.css` menambahkan styling terbatas pada keamanan/pengajuan dengan token biru existing.
- `tests/Feature/TwoRoleWorkflowTest.php`, penyesuaian fixture izin pada CampusAdministrationTest/UiRefinementTest/Pest, serta regresi DashboardTest dan AdminAccessTest. Tes existing dipertahankan.

Working tree telah memiliki banyak perubahan dari pekerjaan sebelumnya. Tidak ada reset, commit, push, atau penghapusan perubahan tersebut selama tahap ini.

## Pengujian dan data

- Laravel: **833 tes, 5547 assertions, seluruhnya lulus**. Baseline 808 tes dipertahankan dan ditambah 25 pengujian workflow/batas akses baru.
- JavaScript: **110 tes lulus**.
- Vite production build berhasil.
- Composer check-platform-reqs lulus pada PHP 8.4.16.
- Composer audit terakhir: **0 advisory dan 0 abandoned package**.
- Pint dan git diff --check lulus.
- Pembaruan keamanan dibatasi pada Laravel **13.44.1** dan enam paket existing secara total (Laravel serta lima paket Symfony) dalam constraint Composer yang sudah digunakan. Pembaruan menutup 30 advisory yang ditemukan pada enam paket existing. Livewire tetap **4.4.8**. Fortify beserta 15 dependency transitifnya ditambahkan tanpa mengubah versi mayor Laravel.
- Seluruh 28 tabel development dibandingkan berdasarkan jumlah record dan SHA-256 isi record, bukan hanya jumlah. Semuanya identik. SQLite integrity_check OK, foreign_key_check tanpa pelanggaran, FK aplikasi aktif.
- Database development: `database/database.sqlite`, environment local. Migration existing tetap 20 record; dua migration baru tetap Pending.

Log pengujian ada di `/tmp/kampuskit-two-role-final-tests.log`, `/tmp/kampuskit-two-role-js-final.log`, `/tmp/kampuskit-two-role-build-final.log`, `/tmp/kampuskit-two-role-platform-final.log`, dan `/tmp/kampuskit-two-role-composer-audit-final.json`. Perbandingan data ada di `/tmp/kampuskit-two-role-data-verification.json` tanpa mencantumkan isi pribadi record.

## Verifikasi browser

Browser memakai aplikasi yang sama dengan database SQLite testing khusus di `/tmp/kampuskit-two-role-browser.sqlite`, akun sintetis, mailer array, dan server sementara pada loopback. Tidak menggunakan kredensial atau sesi development pengguna. Server dan tab pengujian telah ditutup.

Yang diverifikasi langsung:

- Login admin menuju panel admin, logout POST, kemudian login mahasiswa menuju dashboard pribadi.
- Sidebar admin/mahasiswa berbeda, mahasiswa tidak mendapat tautan admin; drawer mobile membuka, Escape dan overlay menutupnya.
- Pengiriman koreksi semester oleh mahasiswa dan tanggapan admin pada pengajuan sintetis; pengajuan berubah status tanpa mengubah nilai.
- Halaman pengajuan, moderasi, keamanan, akademik, dan notifikasi pada lebar 375, 768, dan 1440 piksel: 18 kombinasi pengukuran tanpa overflow halaman atau kontrol keluar layar.
- Screenshot mobile diperiksa untuk keamanan akun, formulir tinjauan, formulir pengajuan, dan daftar pengajuan; light/dark mode serta label form diperiksa.
- Angka notifikasi akademik setelah perbaikan sesuai data pengujian; log browser tidak berisi error JavaScript pada alur yang diperiksa.

Belum diverifikasi langsung: pemindaian QR oleh aplikasi autentikator fisik, pengiriman email melalui layanan nyata, deployment HTTPS/production, serta CRUD dengan akun development asli. Mekanisme TOTP/recovery, signed verification, password reset, CSRF, throttling, ownership, privasi, unique pending, atomic rollback, dan hide/restore diuji otomatis di SQLite terisolasi.

## Cara mencoba setelah persetujuan migration

Masuk melalui `/login`. Admin menggunakan Panel admin untuk akademik, penugasan, laporan, dan moderasi; gunakan Workspace pribadi untuk fitur personal. Mahasiswa membuka detail semester/mata kuliah untuk Ajukan koreksi, atau konten publik untuk Laporkan konten, lalu memantau Pengajuan saya. Admin memberi tanggapan di Laporan dan koreksi. Untuk moderasi, pilih status Disembunyikan lalu Pulihkan dengan alasan bila sudah layak ditampilkan.

Pengguna sendiri mengatur autentikator melalui Keamanan akun, memasukkan password, memindai QR, mengonfirmasi kode, dan menyimpan recovery codes. Jangan mengirim password/secret/recovery codes ke chat. Konfigurasi layanan email diperlukan agar verifikasi dan pemulihan benar-benar terkirim. Tidak ada aktivasi TOTP otomatis pada akun development.
