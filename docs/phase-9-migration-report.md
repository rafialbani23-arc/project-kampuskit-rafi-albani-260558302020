# Penerapan migration Phase 9 — development

Tanggal: 2 November 2026, Asia/Jakarta. Dilakukan setelah persetujuan eksplisit pengguna. Source aplikasi tidak diubah.

## Hasil

- Environment `local`, koneksi `sqlite`, file `database/database.sqlite` pada root KampusKit; bukan :memory: atau production. Path aktual PDO dicocokkan dengan file tersebut.
- Hanya tujuh migration Phase 9 Pending sebelum eksekusi; hash file dicatat dan dicek ulang. Sebelas tabel target belum ada sebelum migration.
- Backup SQLite konsisten dibuat menggunakan SQLite Backup API dari koneksi sumber read-only; snapshot WAL tercakup. Backup dibuka ulang dan dibandingkan digest seluruh row/schema dengan sumber. Integrity check `ok`, FK check tanpa pelanggaran.
- Menjalankan **`php artisan migrate --force`** satu kali; tujuh migration berhasil, seluruhnya **Ran batch 8**. Tidak ada pending tersisa.
- Sebelas tabel baru tersedia, kosong tanpa seeder; primary key, FK cascade, index dan unique budget/preferences/membership diverifikasi melalui PRAGMA.
- Semua record dan schema aplikasi existing identik pada verifikasi setelah migration, smoke test dan full regression, sebelum maintenance dinonaktifkan.
- Tidak ada fresh/wipe/reset/refresh, penghapusan data, seeder, atau perubahan production.

## Backup dan bukti privat

Backup: `storage/app/private/backups/phase9-20261102-095241/database-before-phase9.sqlite`

SHA-256: `b1af3030a80896501c81d081da5071345abb2f4daf8c964027a7f5cabc45eb27`

Ukuran: 499712 bytes. Folder mode 0700, file 0600; owner sama dengan database sumber. File backup dapat dibaca sebagai SQLite mandiri, memakai journal DELETE dan tidak bergantung pada sidecar sumber. Lokasi ini di-ignore Git; tidak ada data backup masuk commit.

Folder backup juga memuat verification.json (snapshot/digest sebelum), after-verification.json (FK/index/kolom serta pembandingan sesudah), smoke-readonly.json dan test-summary.json. Semuanya privat dan tidak berisi dump record pada laporan Git ini.

## Migration yang dijalankan

- `2026_11_02_100001_create_budget_tables.php` — Ran, batch 8
- `2026_11_02_100002_create_campus_preferences_table.php` — Ran, batch 8
- `2026_11_02_100003_create_opportunity_tables.php` — Ran, batch 8
- `2026_11_02_100004_create_campus_event_tables.php` — Ran, batch 8
- `2026_11_02_100005_create_market_listings_table.php` — Ran, batch 8
- `2026_11_02_100006_create_forum_tables.php` — Ran, batch 8
- `2026_11_02_100007_create_emergency_contacts_table.php` — Ran, batch 8

## Pemeriksaan isi existing

Perbandingan mencakup jumlah **dan digest isi**, bukan jumlah saja. Schema tabel existing dan seluruh index existing juga dibandingkan.

| Tabel | Sebelum | Sesudah | Isi |
|---|---:|---:|---|
| users | 1 | 1 | Identik |
| tasks | 7 | 7 | Identik |
| schedules | 3 | 3 | Identik |
| notifications | 5 | 5 | Identik |
| notes | 1 | 1 | Identik |
| note_ratings | 0 | 0 | Identik |
| academic_semesters | 1 | 1 | Identik |
| academic_courses | 1 | 1 | Identik |
| sessions | 2 | 2 | Identik |
| cache | 7 | 7 | Identik |
| cache_locks | 0 | 0 | Identik |
| jobs | 0 | 0 | Identik |
| failed_jobs | 0 | 0 | Identik |
| job_batches | 0 | 0 | Identik |
| password_reset_tokens | 0 | 0 | Identik |

Metadata yang memang berubah: migrations 10 → 17, dengan sepuluh baris lama tetap identik dan tujuh baris baru; sqlite_sequence hanya entry migrations naik tujuh. Sequence record aplikasi lain identik. Tidak ada insert pada sebelas tabel baru, tidak ada FK violation atau korupsi database.

## Sebelas tabel baru

- `budget_transactions` — tersedia, 0 record
- `monthly_budgets` — tersedia, 0 record
- `campus_preferences` — tersedia, 0 record
- `opportunities` — tersedia, 0 record
- `opportunity_marks` — tersedia, 0 record
- `campus_events` — tersedia, 0 record
- `event_marks` — tersedia, 0 record
- `market_listings` — tersedia, 0 record
- `forum_topics` — tersedia, 0 record
- `forum_replies` — tersedia, 0 record
- `emergency_contacts` — tersedia, 0 record

## Smoke test dan fitur

Delapan route GET dirender melalui router Laravel dan middleware web/auth terhadap database development dengan `PRAGMA query_only=ON`, user context hanya di memory dan session driver array. Global maintenance guard dilewati khusus proses smoke agar aplikasi tetap terlindung dari request web biasa. Tidak ada session database, notifikasi, cache atau record bisnis yang ditulis.

| Fitur | Route | Hasil |
|---|---|---|
| Anggaran Kos | /budget | 200; Livewire ter-render |
| Pengingat Jadwal | /reminders | 200; Livewire ter-render |
| Magang & Beasiswa | /opportunities | 200; Livewire ter-render |
| Event & Lomba | /events | 200; Livewire ter-render |
| Marketplace | /marketplace | 200; Livewire ter-render |
| Forum Diskusi | /forum | 200; Livewire ter-render |
| Hotline Darurat | /hotline | 200; Livewire ter-render |
| Pengaturan | /settings | 200; Livewire ter-render |

Pada setiap render ditemukan delapan link menu campus aktif dan nol label “Menunggu migration”. Route dan binding diuji di proses aplikasi, bukan browser/server network end-to-end. Tidak melakukan CRUD manual pada data development. Uji CRUD/authorization/spam/upload/notification yang mengubah data hanya pada SQLite testing :memory:.

## Pengujian regresi

- `php artisan test`: **719 tes lulus, 4480 assertions**.
- `npm run test`: **107 tes lulus**.
- Test runner memakai override sementara APP_MAINTENANCE_DRIVER=cache dan APP_MAINTENANCE_STORE=array agar maintenance file development tetap melindungi aplikasi; phpunit tetap memakai database SQLite :memory:, array cache dan session. Tidak mengubah .env/config source.
- Foreign key runtime aplikasi kembali diverifikasi aktif (`PRAGMA foreign_keys=1`).
- Maintenance semula nonaktif. Diaktifkan sementara untuk backup/cutover/verification, lalu `php artisan up` mengembalikan aplikasi live. Tidak ada worker scheduler/queue penulis database yang ditemukan sebelum cutover; tidak ada proses existing dihentikan.

## Setelah selesai

Reload dashboard untuk mengambil HTML sidebar terbaru. Delapan fitur kini siap dipakai dengan data pengguna; tabel baru masih kosong karena tidak ada seed.

Pengingat otomatis tetap memerlukan scheduler yang berjalan (`php artisan schedule:work` secara lokal); tidak ada daemon/cron/LaunchAgent baru dijalankan atau dibuat. Preferensi pengingat kelas opt-in. Pemeriksaan manual melalui tombol di halaman pengingat tersedia. Scheduler deadline existing tidak diubah.

Checklist interaksi browser/CRUD tetap berada pada phase-9-final-report.md. Penerapan ini tidak mengklaim semua interaksi browser diuji ulang. Data baru hasil penggunaan setelah maintenance dinonaktifkan tentu dapat bertambah secara normal; klaim digest identik berlaku pada verifikasi cutover sebelum aplikasi dibuka kembali.
