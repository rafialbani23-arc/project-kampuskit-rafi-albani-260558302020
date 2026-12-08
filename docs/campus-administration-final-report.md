# Pengelolaan KampusKit oleh kampus

Implementasi dan aktivasi development selesai pada 16 November 2026.

## Perilaku yang tersedia

- Login bersama di `/login`. Tujuan mengikuti peran database.
- Panel admin menampilkan statistik akun, mahasiswa, petugas, semester, dan mata kuliah dari database.
- Admin mengelola peran akun melalui `/admin/users/{user}/edit`. Perubahan memerlukan password admin dan konfirmasi akses. Akun sendiri serta admin terakhir dilindungi.
- Peran `academic_staff` mewakili petugas akademik. Admin dan petugas akademik berwenang mengelola rekam akademik seluruh mahasiswa pada instance ini. Pembatasan per dosen/per kelas belum dibuat. Tidak ada akun development yang dipromosikan selama pekerjaan ini.
- `/admin/students` menyediakan pencarian dan pagination mahasiswa. Semester, mata kuliah, SKS, serta nilai dikelola pada mahasiswa yang dipilih.
- Mahasiswa membaca rekam akademiknya sendiri. Mutasi semester dan mata kuliah diblokir pada HTTP dan Livewire. Kalkulator, grafik, dan simulator tetap menggunakan service yang sudah ada.
- `/admin/assignments` menyediakan penugasan resmi. Tugas dimiliki mahasiswa penerima. Isi serta deadline dikelola admin/petugas, progres dapat diperbarui penerima melalui Kanban.
- Tugas pribadi mahasiswa tetap dapat dibuat dan dikelola pemiliknya.
- Peluang magang/beasiswa dan event hanya dapat dibuat, diedit, serta dihapus admin. Mahasiswa tetap dapat mencari dan menyimpan katalog.
- Publikasi direktori kontak hanya dapat dilakukan admin dengan sumber layanan. Kontak pribadi tetap dikelola pemilik.
- `/admin/moderation` menampilkan catatan public, listing, topik, dan balasan forum. Penghapusan memerlukan konfirmasi dan alasan, memakai transaksi serta mencatat tindakan. Catatan private berada di luar query moderasi.
- `/admin/audit` dan profil akademik mahasiswa menampilkan jejak sebelum/sesudah, pelaku, waktu WIB, dan alasan. Audit akademik serta perubahan data terjadi dalam transaksi yang sama. Jejak baru dimulai sejak fitur ini diterapkan.
- Data pribadi di modul catatan private, anggaran kos, jadwal pribadi, dan tugas pribadi tetap dilindungi ownership.

## Sumber implementasi

- `routes/admin.php` untuk rute administrasi dengan middleware auth dan gate kewenangan.
- `app/Http/Controllers/Admin/{Dashboard,User,StudentAcademic,AcademicRecord,Assignment,Moderation,Audit}Controller.php`.
- `app/Http/Requests/Admin/AcademicRecordRequest.php` memakai kembali aturan grade, SKS, dan tahun akademik existing.
- `app/Services/AcademicRecordWriter.php` memusatkan transaksi serta pencatatan riwayat.
- Model User, Task, policy semester/course/task, request update status, dan TaskResource mengikuti kewenangan baru.
- Komponen Campus Discovery/Hotline dan controller halaman create/edit menerapkan pembatasan publikasi di server.
- Views `resources/views/admin`, komponen `components/admin/delete-form`, sidebar, dan views akademik/kanban mengikuti role.
- CSS admin memakai design tokens biru existing, form field reusable, dark mode, serta penyesuaian filter mobile.
- Tes regresi lama tetap dipertahankan. Fixture mutasi akademik/katalog diperbarui agar menggunakan petugas/admin sesuai aturan baru.

## Migration development

Dua migration diterapkan setelah pengguna menyetujui backup dan penerapannya.

- `2026_11_16_100000_create_academic_audit_logs_table` berstatus Ran pada batch 10.
- `2026_11_16_100001_add_official_assignment_fields_to_tasks_table` berstatus Ran pada batch 10.

`academic_audit_logs` menyimpan actor/student FK nullable, subject type/id, action, JSON sebelum/sesudah, alasan, dan waktu. Foreign key memakai nullOnDelete agar jejak bertahan. `tasks` memperoleh `is_official` default false serta `assigned_by` nullable FK. Data tugas lama tetap pribadi.

Backup konsisten menggunakan SQLite online backup berada di `/Users/rafialbani/Herd/kampuskit/storage/app/private/backups/campus-administration-20261116-212345/database-before-campus-administration.sqlite`.

SHA-256 `861873f8d73ff7189e0be23ca242a59ce4f7d9928dca3f83796855628280ef49`. Backup dan manifest mode 0600, direktori 0700, dilindungi Git ignore. integrity_check dan foreign_key_check lulus. SQLite development yang diverifikasi adalah `database/database.sqlite`, environment local, foreign key aktif.

Tidak ada seeder, reset, fresh, wipe, atau perubahan data contoh pada database development.

## Data existing

Setiap tabel lama dibandingkan menggunakan jumlah record dan SHA-256 isi seluruh kolom lama, dengan pengurutan rowid. Semua record identik. Tabel migrations bertambah tepat dua record yang disetujui. Penambahan kolom tugas diverifikasi default false/null.

| Tabel | Sebelum | Sesudah | Isi kolom lama |
|---|---:|---:|---|
| academic_courses | 1 | 1 | Identik |
| academic_semesters | 2 | 2 | Identik |
| budget_transactions | 5 | 5 | Identik |
| cache | 15 | 15 | Identik |
| cache_locks | 0 | 0 | Identik |
| campus_events | 1 | 1 | Identik |
| campus_preferences | 1 | 1 | Identik |
| emergency_contacts | 1 | 1 | Identik |
| event_marks | 0 | 0 | Identik |
| failed_jobs | 0 | 0 | Identik |
| forum_replies | 0 | 0 | Identik |
| forum_topics | 1 | 1 | Identik |
| job_batches | 0 | 0 | Identik |
| jobs | 0 | 0 | Identik |
| market_listings | 1 | 1 | Identik |
| monthly_budgets | 0 | 0 | Identik |
| note_ratings | 0 | 0 | Identik |
| notes | 1 | 1 | Identik |
| notifications | 12 | 12 | Identik |
| opportunities | 1 | 1 | Identik |
| opportunity_marks | 0 | 0 | Identik |
| password_reset_tokens | 0 | 0 | Identik |
| schedules | 3 | 3 | Identik |
| sessions | 2 | 2 | Identik |
| tasks | 8 | 8 | Identik |
| users | 3 | 3 | Identik |

Manifest dan verification.json tersedia di direktori backup.

## Pengujian

- Full Laravel suite setelah migration development menggunakan SQLite memory — 808 tes, 5341 assertions, lulus.
- JavaScript — 110 tes lulus.
- Production build Vite berhasil.
- Composer check-platform-reqs lulus.
- Laravel Pint dan git diff --check lulus.
- Browser memakai preview HTML dari database testing sintetis. Sembilan halaman admin diperiksa pada 375, 768, dan 1440 piksel. Tidak ada overflow horizontal atau input keluar layar. Enam halaman tambahan diperiksa pada dark mode mobile.
- Toggle tema, layout, label form, dan kontrol sidebar ditinjau. Form moderasi mobile dirapikan setelah inspeksi screenshot.
- Penyimpanan nilai, rollback transaksi saat audit gagal, nesting silang, assignment ownership/progress, pemalsuan role, CSRF, privasi notes, dan moderasi diuji otomatis.

## Verifikasi manual lanjutan

- Login dengan akun admin development, lalu buka Panel admin dan Akademik mahasiswa.
- Buat satu mahasiswa uji melalui registrasi jika diperlukan. Pilih mahasiswa tersebut ketika mencatat semester, mata kuliah, dan nilai.
- Periksa pembaruan IP/IPK/grafik dari akun mahasiswa dan akses baca data mahasiswa lain.
- Berikan penugasan pada mahasiswa uji dan perbarui progres melalui Kanban.
- Uji perubahan peran pada akun uji memakai password admin. Perhatikan cakupan Petugas akademik seluruh mahasiswa.
- Uji publikasi katalog serta moderasi hanya pada konten uji yang memang boleh dihapus.
- Pengujian CRUD browser dengan kredensial development belum dilakukan. Seluruh write test memakai database terisolasi.

## Batas kewenangan

Role petugas akademik berlaku untuk seluruh mahasiswa. Kewenangan per dosen/per kelas memerlukan rancangan relasi penugasan tambahan. Alur moderasi memakai penghapusan permanen dengan konfirmasi dan alasan. Sistem laporan pelanggaran oleh pengguna belum menjadi bagian tahap ini.

Tidak ada dependency baru. Rumus IP/IPK dan scheduler deadline tetap memakai implementasi existing.
