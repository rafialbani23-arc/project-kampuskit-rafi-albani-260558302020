# Phase 9 — checkpoint pengembangan

Baseline lokal e19f174. Tidak menjalankan migration/seeder development. Semua migration diuji menggunakan RefreshDatabase SQLite :memory:. Tabel existing tidak diubah.

1. Anggaran Kos: implementasi selesai; 3 tes modul lulus. Fondasi campus layout, Gate ownership dan registry route ikut checkpoint ini. Menu bergantung kesiapan tabel; route yang dibuka sebelum migration memberi 503 informatif.
2. Pengingat Jadwal: selesai; 36 tes modul/deadline/notifikasi/dashboard lulus. Command kampuskit:sync-campus-reminders setiap menit, opt-in kelas, UUID per pertemuan; scheduler deadline existing tidak diubah.
3. Magang & Beasiswa: selesai; 10 tes modul/dashboard lulus. Katalog kontribusi pengguna, detail, CRUD owner, search/type, status pribadi unik.
4. Event & Lomba: selesai; 14 tes event/katalog/pengingat/dashboard lulus. Starts_at UTC, UI WIB, saved status dan reminder 24 jam unik.
5. Marketplace: selesai; 11 tes marketplace/dashboard lulus. Gambar JPEG/PNG/WebP privat, controller auth/nosniff, harga integer, kontak consent ganda, CRUD owner dan status terjual.
6. Forum: selesai; 10 tes forum/dashboard lulus. Topik/balasan CRUD owner, pagination terpisah, escape teks dan RateLimiter 10 kiriman/menit/akun.
7. Hotline: selesai; 10 tes hotline/dashboard lulus. Kontak private/public milik pengguna, kategori/search dan tel: tersanitasi. Tidak ada nomor resmi/seeder.
8. Pengaturan: selesai; 34 tes modul/auth/dashboard lulus. Profil sendiri, current_password untuk ganti email/password, password hashed dan token remember diputar; preferensi tema/notifikasi/privacy memakai campus_preferences.

Migration 2026_11_02_100001_create_budget_tables.php membuat budget_transactions (pemilik, judul, jenis, kategori, nominal rupiah integer, tanggal) dan monthly_budgets (pemilik, bulan, nominal; unique user/month). Keduanya FK users cascade, tanpa mengubah users.

Migration 2026_11_02_100002_create_campus_preferences_table.php membuat preferensi per pengguna (unique user_id): tema, notifikasi kelas/event, lead time, consent kontak. Default kelas nonaktif; pengaturan lain dipakai modul berikutnya. Belum diterapkan di development.

Migration 2026_11_02_100003_create_opportunity_tables.php membuat opportunities dan opportunity_marks (unique user/opportunity), cascade FK. Semua URL eksternal http/https tanpa credential; tidak di-fetch server.

Migration 2026_11_02_100004_create_campus_event_tables.php membuat campus_events dan event_marks, unique user/event dan FK cascade.

Migration 2026_11_02_100005_create_market_listings_table.php membuat market_listings beserta metadata gambar privat/kontak. File bukan di database dan tidak masuk Git.

Migration 2026_11_02_100006_create_forum_tables.php membuat forum_topics dan forum_replies, FK cascade serta index category/date dan topic/id.

Migration 2026_11_02_100007_create_emergency_contacts_table.php membuat emergency_contacts, private default, FK user cascade dan index visibility/category.

Pengaturan tidak memerlukan migration kedelapan: memakai tabel campus_preferences dari 100002 dan kolom users existing. Tidak ada ALTER TABLE users. Tema bootstrap server dengan prioritas localStorage existing.

## QA akhir

Seluruh delapan modul selesai. Full suite final: 719 Laravel / 4480 assertions, 107 JavaScript, production build dan platform requirements lulus. Chrome headless pada snapshot testing: 24 route/viewport lulus untuk startup/sidebar/tema. CRUD browser terhadap server belum dijalankan; checklist tersedia di docs/phase-9-final-report.md.

Tujuh migration Phase 9 tetap Pending pada development; tidak ada seeder atau migration development dijalankan. Menu aktif setelah schema tersedia. Menunggu persetujuan pengguna untuk menerapkan tujuh migration tersebut, bukan memulai implementasi modul lagi.

## Penerapan development setelah persetujuan

Tujuh migration sudah diterapkan dengan migrate --force, seluruhnya Ran batch 8. Sebelas tabel baru tersedia; delapan menu aktif. Backup konsisten dan pemeriksaan digest record existing lulus; regresi 719 Laravel / 107 JavaScript lulus. Maintenance sementara sudah dinonaktifkan. Lihat docs/phase-9-migration-report.md untuk detail. Pernyataan Pending di atas adalah log historis checkpoint sebelum persetujuan.
