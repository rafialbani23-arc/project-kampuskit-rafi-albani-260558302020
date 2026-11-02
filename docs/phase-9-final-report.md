# Phase 9 — Complete Campus Ecosystem

Tanggal: 2 November 2026, Asia/Jakarta. Baseline: e19f174 (675 Laravel / 104 JavaScript). Repository lokal saja; tidak ada remote/push.

> Update penerapan: tujuh migration Phase 9 telah disetujui dan diterapkan pada SQLite development, seluruhnya Ran batch 8. Delapan menu aktif. Lihat [laporan migration](phase-9-migration-report.md) untuk backup dan bukti data existing.

## Status implementasi

Delapan modul memiliki implementasi fungsional dan tes SQLite :memory:. **Migration development sudah diterapkan setelah persetujuan pengguna (batch 8).** Sidebar mengaktifkan menu hanya jika seluruh tabel modul tersedia; sebelum itu tertulis “Menunggu migration”. GET langsung menampilkan respons 503 informatif. Ini gating schema, bukan halaman pengganti implementasi modul.

| Modul | Hasil |
|---|---|
| Anggaran Kos | CRUD pemasukan/pengeluaran, kategori, filter bulan/kategori, anggaran bulanan unik per akun/bulan, saldo serta grafik pengeluaran harian dengan data teks aksesibel. Nilai uang integer rupiah; summary seluruh bulan, filter kategori hanya daftar. |
| Pengingat Jadwal | Preferensi opt-in kelas dan jeda 5/10/15/30/60 menit, daftar kelas asli, periksa manual, Notification Center, command scheduler setiap menit. Tidak mengirim email/pesan eksternal. |
| Magang & Beasiswa | Katalog kontribusi pengguna, search/type, detail sumber, CRUD owner, simpan dan status saved/applied/interview/accepted/rejected/withdrawn. Deadline tampil dan diurutkan terdekat. Status tiap pengguna privat. |
| Event & Lomba | Katalog/detail/search/kategori, CRUD owner, simpan/status interested/going/attended/cancelled, pengingat dalam 24 jam sebelum event untuk status interested/going jika preferensi aktif. Input WIB disimpan UTC. |
| Marketplace | Listing, kategori/harga/status/search, CRUD owner, tanda terjual. Gambar JPEG/PNG/WebP maksimal 2 MB/3000px disimpan di disk local privat, disajikan lewat route auth dengan nosniff/CSP. Kontak hanya dibuka pengguna login setelah persetujuan listing dan preferensi penjual; ditinjau ulang setiap render. Tidak ada pembayaran atau pengiriman pesan. |
| Forum | Topik/balasan CRUD owner, kategori/search, pagination topik dan balasan terpisah. Konten plain text escaped. RateLimiter 10 kiriman/menit/akun. Identitas publik memakai label mahasiswa, tidak menampilkan email. |
| Hotline | Direktori kontribusi komunitas dan kontak pribadi, kategori/search, CRUD owner, default private, tombol tel: tersanitasi, sumber eksternal opsional. **Tidak ada nomor resmi buatan, seed, atau badge terverifikasi.** |
| Pengaturan | Profil sendiri, email unik dengan normalisasi identik login dan password saat ini untuk perubahan email; ganti password dengan konfirmasi, hash, rotasi remember token dan regenerasi session. Tema tersimpan pada preferences + localStorage; notifikasi kelas/event dan consent kontak. |

Tidak mengubah rumus IP/IPK, authentication controller/request existing, resource routes existing, schema existing, atau scheduler deadline tugas existing. Notifikasi deadline tugas tetap aktif; pengaturan notifikasi baru mengontrol kelas dan event.

## Route dan komponen Livewire

Seluruh route baru memakai middleware auth:

| Route GET | Nama route | Livewire |
|---|---|---|
| /budget | campus.budget | Campus/Budget |
| /reminders | campus.reminders | Campus/Reminders |
| /opportunities | campus.opportunities | Campus/Opportunities |
| /events | campus.events | Campus/Events |
| /marketplace | campus.marketplace | Campus/Marketplace |
| /forum | campus.forum | Campus/Forum |
| /hotline | campus.hotline | Campus/Hotline |
| /settings | campus.settings | Campus/Settings |
| /marketplace/images/{listing} | campus.market-image | Controller stream gambar privat |

CRUD baru memakai action Livewire dengan CSRF/web middleware, validation server dan ownership. Identifier edit/detail/reveal dikunci dengan Locked. Route HTTP fitur existing tetap tersedia. Fondasi reusable: CampusComponent, Discovery, campus fields/feedback, registry Modules dan CampusPageController.

Service SyncCampusReminders dan notification CampusReminder memakai database notifications existing. UUID v5 berdasarkan pengguna + record + occurrence, primary key database melindungi race; sinkronisasi ulang tidak menghasilkan duplikasi. Kelas yang telah mulai tidak diberi pengingat baru; event lewat/cancelled juga dikecualikan. Tugas tidak dimutasi.

## Migration baru — seluruhnya Ran pada development (batch 8)

Hasil status awal: sepuluh migration existing Ran dan tujuh Phase 9 Pending. Setelah persetujuan dan penerapan, seluruh tujuh Phase 9 **Ran batch 8**, tanpa pending lain.

| File (database/migrations/) | Tabel / struktur utama |
|---|---|
| 2026_11_02_100001_create_budget_tables.php | budget_transactions: user, title, type, category, amount integer, occurred_on, timestamps; index user/date. monthly_budgets: user, month, amount, timestamps; unique user/month. |
| 2026_11_02_100002_create_campus_preferences_table.php | campus_preferences: unique user, theme, schedule_notifications, event_notifications, minutes_before, share_contact, timestamps. Default kelas nonaktif, kontak nonaktif. |
| 2026_11_02_100003_create_opportunity_tables.php | opportunities: user, title, type, organization, location, description, deadline, url, timestamps; index type/deadline. opportunity_marks: user/opportunity/status, unique user/opportunity. |
| 2026_11_02_100004_create_campus_event_tables.php | campus_events: user, title, type, organization/location/description, starts_at UTC, deadline, url, timestamps; index type/start. event_marks: user/event/status, unique user/event. |
| 2026_11_02_100005_create_market_listings_table.php | market_listings: user/title/description/category/price/status, contact_type/contact_value/allow_contact, private image_path, timestamps; index status/category. |
| 2026_11_02_100006_create_forum_tables.php | forum_topics: user/title/category/body/timestamps, index category/date. forum_replies: user/topic/body/timestamps, index topic/id. |
| 2026_11_02_100007_create_emergency_contacts_table.php | emergency_contacts: user/name/category/phone/visibility/notes/source_url/timestamps, index visibility/category. |

Total sebelas tabel baru. Semua FK ke users/record induk memakai cascade delete; unique membership dan budget diuji pada database testing. Tidak ada ALTER/DROP tabel existing. Method down hanya menyebut tabel baru, tidak dijalankan pada development. Pengaturan menggunakan tabel preferences bersama sehingga tidak memerlukan migration kedelapan.

Setelah persetujuan, menjalankan `php artisan migrate --force` pada development. Tidak menjalankan seeder, fresh, refresh, reset atau wipe; production tidak disentuh. RefreshDatabase pada test suite berjalan dengan konfigurasi testing SQLite :memory:.

## Pengujian dan QA

Hasil final: **719 tes Laravel / 4480 assertions lulus; 107 tes JavaScript lulus; production Vite build berhasil; composer check-platform-reqs exit 0, seluruh requirement success.** Baseline 675/104 tetap lulus; tambahan 44 kasus Laravel dan 3 tes JavaScript. Checkpoint modul diuji sebelum lanjut. Tes DashboardTest diperbarui untuk menyatakan jumlah dan allowlist route modul yang kini benar-benar tersedia; assertion tidak dihapus atau dilonggarkan menjadi sembarang URL.

Tambahan QA lintas modul mencakup semua route guest/auth, schema pending 503, agregasi anggaran, koleksi pribadi/pagination, event opt-out/past/cancelled, FK/unique, Locked ID, pencabutan consent kontak, password confirmation dan login setelah perubahan email.

Temuan QA yang diperbaiki:

- getTableListing Laravel 13 memberi nama schema-qualified secara default. Registry memakai schemaQualified:false dan cache request-local untuk satu pembacaan daftar tabel, bukan query schema per menu.
- Form baru menormalisasi whitespace sebelum validation.
- Email pengaturan dinormalisasi lowercase/trim seperti LoginRequest existing untuk mencegah gagal login sesudah mengganti email.
- Interceptor kegagalan transport shared juga mencakup campus.*; pesan hasil tetap bergantung server.
- Sidebar pending schema dibedakan dari label Segera Hadir.

## Checkpoint Git lokal

| Commit | Modul |
|---|---|
| e19f174 | Baseline aman sebelum Phase 9 |
| 289d34c | Anggaran Kos + fondasi workspace campus |
| e2e1342 | Pengingat kelas + preferensi + notifikasi deterministik |
| 118f8aa | Magang & Beasiswa + tracking pribadi |
| 5384f17 | Event & Lomba + pengingat event |
| 987dbfb | Marketplace + gambar privat + consent kontak |
| 0d95ec2 | Forum + batas kiriman |
| 5e13414 | Hotline private/komunitas |
| 0093ca9 | Pengaturan profil/password/tema/privacy |

Checkpoint QA akhir mencakup tes integrasi, refinement bersama dan laporan ini; lihat `git log -1` setelah penutupan. Tidak ada database, upload, credential, log atau file sementara masuk commit. Git identity generik lokal tetap digunakan.

## Browser

Chrome headless/CDP pada **snapshot dari SQLite testing**, built assets, viewport tepat 375/768/1440: **24 kombinasi route/viewport lulus**, tanpa error JavaScript. Sidebar buka/tutup, overlay, Escape, collapse desktop dan theme toggle diperiksa pada seluruh delapan halaman. Request fetch snapshot diblokir. Ini bukan pengujian CRUD/AJAX end-to-end pada server development, dan tidak mengklaim semua transaksi UI telah diuji browser.

Checklist manual setelah migration disetujui:

1. Budget: tambah pemasukan/pengeluaran, edit/hapus fixture pribadi, filter bulan/kategori, cocokkan total/sisa anggaran/grafik.
2. Reminder: aktifkan preferensi, buat jadwal uji, periksa sebelum kelas; jalankan sync berulang dan pastikan hanya satu notifikasi.
3. Opportunities: tambah info uji dengan sumber valid, search/filter, detail, simpan/status dua akun; pastikan tracking pengguna lain tidak muncul.
4. Events: waktu WIB dan deadline, status interested/going/cancelled; periksa reminder, nonaktifkan preferensi dan ulangi.
5. Marketplace: upload JPEG/PNG/WebP valid/invalid/oversize, replace/hapus listing fixture, tandai terjual; buka kontak dua akun dengan consent aktif/nonaktif. Uji kembali setelah consent ditarik.
6. Forum: CRUD topik/balasan, pergantian halaman, query, percobaan XSS sebagai teks dan rate limit. Konfirmasi delete thread menjelaskan cascade balasan.
7. Hotline: tambah kontak private/public yang telah diverifikasi sendiri, pencarian kategori, tel: melalui tindakan pengguna; cek private tidak muncul di akun kedua.
8. Settings: ubah nama/email/password, invalid current password/confirmation, login ulang dengan email baru, theme + reload, toggle notifikasi/privacy.
9. Seluruh halaman: keyboard/focus, input labels/error/live announcements, mobile drawer setelah request Livewire/morph, teks panjang, dark mode/reduced motion, slow network/offline dan session expired.

Jangan memakai record pengguna existing untuk pengujian hapus. Gunakan akun/fixture khusus.

## Risiko dan batas

- Katalog/marketplace/forum/direktori adalah kontribusi authenticated user, bukan informasi resmi terverifikasi. Belum ada peran administrator, moderasi/report queue, verifikasi penyelenggara atau penjual. Perlu moderasi sebelum membuka komunitas publik yang luas.
- Tidak ada payment, chat, pengiriman email/WhatsApp/push, external messaging atau import data otomatis. Tidak ada nomor hotline resmi bawaan.
- Spam limiter forum per akun bukan CAPTCHA/IP abuse protection lintas akun. URL sumber tidak di-fetch server dan dibatasi HTTP/HTTPS tanpa credential, namun isi sumber eksternal tetap harus diperiksa pengguna.
- Gambar original tervalidasi disimpan privat; metadata EXIF tidak dihapus otomatis. Penghapusan akun lewat administrasi eksternal dapat memerlukan pembersihan file orphan; fitur hapus akun tidak dibuat.
- State submit/loading bukan idempotency global terhadap replay lintas tab. Database constraint mencegah duplikat membership/preferences/notification, bukan seluruh transaksi keuangan yang identik.
- Penggantian password memutar remember token/regenerasi session saat ini; tidak mengklaim seluruh session perangkat lain telah dimatikan.
- Theme localStorage perangkat memiliki prioritas terhadap fallback preference server. User perlu reload header setelah mengubah profil; tidak ada realtime lintas tab/polling baru.
- Jadwal kelas berulang mingguan tanpa kalender libur/pengecualian tanggal; event reminder menggunakan window 24 jam, tanpa pengulangan custom. Scheduler harus berjalan; downtime yang melewati window tidak mengirim pengingat terlambat.
- SQLite LIKE tidak menjamin case-fold semua Unicode. Kategori fixed allowlist, bukan taxonomy CRUD terpisah.

## Prosedur penerapan development — arsip (sudah disetujui dan selesai)

Prosedur di bawah telah dilakukan setelah persetujuan pengguna. Detail aktual dan backup ada pada phase-9-migration-report.md.

1. Pastikan environment development dan koneksi SQLite yang benar; buat backup SQLite konsisten yang tidak masuk Git.
2. Catat jumlah serta digest record existing; `php artisan migrate:status`. Jika terdapat pending selain tujuh migration Phase 9 yang ditinjau, hentikan dan laporkan.
3. Setelah disetujui, jalankan migration baru, tanpa fresh/refresh/wipe. Perintah normal `php artisan migrate` hanya tepat jika pending masih tujuh file di atas. Dapat membatasi dengan opsi --path untuk tujuh file tersebut jika diperlukan.
4. Verifikasi status Ran/batch, FK/index/unique, sebelas tabel baru dan record existing identik. Jangan menguji cascade dengan data development existing.
5. Jalankan suite testing terisolasi dan checklist browser dengan fixture manual tersendiri. Menu akan aktif ketika tabel tersedia.
6. Untuk scheduler lokal, jalankan `php artisan schedule:work` di terminal yang tetap terbuka; tidak ada LaunchAgent/cron/background service permanen dibuat oleh pengerjaan ini. Command pemeriksaan manual: `php artisan kampuskit:sync-campus-reminders` setelah schema tersedia.

**Penerapan selesai: tujuh migration Ran batch 8; backup terverifikasi, sebelas tabel tersedia dan delapan menu aktif.**

## Manifest file Phase 9

- `app/Console/Commands/SyncCampusReminders.php`
- `app/Http/Controllers/CampusPageController.php`
- `app/Http/Controllers/MarketImageController.php`
- `app/Livewire/Campus/Budget.php`
- `app/Livewire/Campus/CampusComponent.php`
- `app/Livewire/Campus/Discovery.php`
- `app/Livewire/Campus/Events.php`
- `app/Livewire/Campus/Forum.php`
- `app/Livewire/Campus/Hotline.php`
- `app/Livewire/Campus/Marketplace.php`
- `app/Livewire/Campus/Opportunities.php`
- `app/Livewire/Campus/Reminders.php`
- `app/Livewire/Campus/Settings.php`
- `app/Models/BudgetTransaction.php`
- `app/Models/CampusEvent.php`
- `app/Models/CampusPreference.php`
- `app/Models/EmergencyContact.php`
- `app/Models/EventMark.php`
- `app/Models/ForumReply.php`
- `app/Models/ForumTopic.php`
- `app/Models/MarketListing.php`
- `app/Models/MonthlyBudget.php`
- `app/Models/Opportunity.php`
- `app/Models/OpportunityMark.php`
- `app/Notifications/CampusReminder.php`
- `app/Providers/AppServiceProvider.php`
- `app/Rules/SafeWebUrl.php`
- `app/Services/SyncCampusReminders.php`
- `app/Support/Campus/Modules.php`
- `app/Support/Campus/ThemePreference.php`
- `database/migrations/2026_11_02_100001_create_budget_tables.php`
- `database/migrations/2026_11_02_100002_create_campus_preferences_table.php`
- `database/migrations/2026_11_02_100003_create_opportunity_tables.php`
- `database/migrations/2026_11_02_100004_create_campus_event_tables.php`
- `database/migrations/2026_11_02_100005_create_market_listings_table.php`
- `database/migrations/2026_11_02_100006_create_forum_tables.php`
- `database/migrations/2026_11_02_100007_create_emergency_contacts_table.php`
- `docs/phase-9-final-report.md`
- `docs/phase-9-progress.md`
- `resources/css/app.css`
- `resources/css/campus.css`
- `resources/js/dashboard.js`
- `resources/js/workspace-requests.js`
- `resources/views/campus/budget.blade.php`
- `resources/views/campus/discovery.blade.php`
- `resources/views/campus/forum.blade.php`
- `resources/views/campus/hotline.blade.php`
- `resources/views/campus/marketplace.blade.php`
- `resources/views/campus/page.blade.php`
- `resources/views/campus/pending.blade.php`
- `resources/views/campus/reminders.blade.php`
- `resources/views/campus/settings.blade.php`
- `resources/views/components/campus/feedback.blade.php`
- `resources/views/components/campus/fields.blade.php`
- `resources/views/components/dashboard/sidebar.blade.php`
- `resources/views/components/layout.blade.php`
- `resources/views/livewire/notification-center.blade.php`
- `routes/campus.php`
- `routes/console.php`
- `routes/web.php`
- `tests/Feature/CampusBudgetTest.php`
- `tests/Feature/CampusEventsTest.php`
- `tests/Feature/CampusForumTest.php`
- `tests/Feature/CampusHotlineTest.php`
- `tests/Feature/CampusIntegrationTest.php`
- `tests/Feature/CampusMarketplaceTest.php`
- `tests/Feature/CampusOpportunitiesTest.php`
- `tests/Feature/CampusRemindersTest.php`
- `tests/Feature/CampusSettingsTest.php`
- `tests/Feature/DashboardTest.php`
- `tests/JavaScript/dashboard.test.mjs`
- `tests/JavaScript/workspace-livewire.test.mjs`

Generated assets public/build diperbarui oleh Vite dan tetap di-ignore Git.
