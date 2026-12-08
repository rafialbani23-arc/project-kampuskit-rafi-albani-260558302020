# KampusKit

**Ruang mahasiswa untuk mengelola kuliah dan keseharian dalam satu tempat.**

KampusKit adalah aplikasi web yang menggabungkan tugas, jadwal kuliah, catatan, perkembangan akademik, anggaran kos, dan informasi kampus. Administrator mengelola data resmi dan moderasi; mahasiswa menggunakan ruang pribadi untuk belajar dan memantau kegiatan.

Repository publik: https://github.com/rafialbani23-arc/kampuskit

## Fitur utama

- Dashboard ringkasan tugas, agenda hari ini, dan pengguna aktif.
- Board Kanban To-Do, In Progress, dan Done; pencarian, filter, deadline, serta perubahan status.
- Jadwal kuliah mingguan dan pengingat kegiatan.
- Semester, mata kuliah, nilai, IP/IPK, serta simulasi target akademik.
- Catatan pribadi/publik, pencarian, dan penilaian catatan publik.
- **Asisten belajar AI:** ringkasan, penjelasan sederhana, dan lima soal dengan jawaban serta pembahasan. Mendukung Groq Cloud, Gemini, dan OpenAI.
- Pencatatan anggaran dan transaksi, informasi magang/beasiswa, event/lomba, marketplace, forum, serta kontak darurat.
- Panel admin untuk akademik, penugasan resmi, moderasi, laporan/koreksi, dan riwayat administrasi.
- Login, registrasi, pemulihan akun, serta dukungan verifikasi email dan autentikasi dua faktor.
- Tampilan responsif dengan tema terang dan gelap.

Akses dibatasi berdasarkan peran dan kepemilikan data. Admin tidak otomatis mendapat akses catatan pribadi mahasiswa lain. Penugasan dan data resmi dibuat/dikelola admin; mahasiswa mengelola progres sesuai hak aksesnya.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Backend | PHP, Laravel 13, Eloquent ORM, Laravel Fortify |
| Antarmuka | Blade, Livewire 4, Alpine.js, Tailwind CSS 4 |
| Build | Vite 8, npm |
| Database lokal | SQLite; konfigurasi Laravel juga tersedia untuk MySQL |
| AI | Laravel HTTP client; Groq Chat Completions, Gemini Interactions, OpenAI Responses |
| Pengujian | Pest, PHPUnit, Node.js Test Runner |

Versi dependency yang digunakan dikunci di `composer.lock` dan `package-lock.json`.

## Prasyarat

- PHP **8.3 atau lebih baru**, beserta ekstensi yang diminta Composer/Laravel, termasuk PDO SQLite untuk konfigurasi lokal.
- Composer 2.
- Node.js **22.12+** (atau versi lebih baru yang didukung Vite 8) dan npm.
- Git dan akses internet untuk dependency, font pada build awal, serta layanan AI bila diaktifkan.

## Instalasi

Perintah berikut dijalankan dari terminal. Contoh menggunakan macOS/Linux; di Windows gunakan Git Bash atau sesuaikan perintah penyalinan file.

```bash
git clone https://github.com/rafialbani23-arc/kampuskit.git
cd kampuskit
composer install
npm ci
cp .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate
php artisan storage:link
npm run build
```

Gunakan konfigurasi SQLite bawaan di `.env`:

```dotenv
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite
DB_URL=
SESSION_DRIVER=database
CACHE_STORE=database
MAIL_MAILER=log
```

Biarkan `DB_DATABASE` tidak diatur untuk memakai `database/database.sqlite`, atau isi dengan **path absolut** ke file tersebut. Jangan mengisi `DB_DATABASE=kampuskit` saat memakai SQLite. Untuk MySQL, buat database terlebih dahulu dan sesuaikan koneksi serta kredensialnya sebelum menjalankan migration.

Database, akun pengguna, API key, dan file unggahan lokal tidak disertakan dalam repository. Database baru dibentuk melalui migration. Aplikasi dapat dijalankan tanpa AI; fitur AI dinonaktifkan sampai key dikonfigurasi.

## Menjalankan project

Setelah build selesai:

```bash
php artisan serve
```

Buka http://localhost:8000 dan buat akun melalui halaman registrasi.

Untuk mengembangkan tampilan, jalankan `npm run dev` di terminal kedua sambil server PHP tetap berjalan. Laravel Herd juga dapat digunakan; sesuaikan `APP_URL` dengan domain lokal, misalnya `http://kampuskit.test`.

### Membuat administrator

Daftarkan akun terlebih dahulu melalui website, kemudian jalankan:

```bash
php artisan kampuskit:make-admin email-akun-kamu@example.com
```

Ganti email contoh dengan email akun yang baru didaftarkan, lalu login kembali. Tidak ada password admin bawaan. Penetapan admin dicatat dalam riwayat administrasi.

### Scheduler dan email

Untuk menguji pengingat terjadwal secara lokal, jalankan pada terminal terpisah:

```bash
php artisan schedule:work
```

`MAIL_MAILER=log` menulis email pengembangan ke log lokal. Untuk pengiriman email sungguhan, pengelola perlu mengonfigurasi layanan email pada server. Jangan membuka log kepada publik.

## Mengaktifkan AI (opsional)

Contoh konfigurasi Groq Cloud di `.env`:

```dotenv
STUDY_AI_ENABLED=true
STUDY_AI_PROVIDER=groq
GROQ_API_KEY=isi_api_key_asli_di_server
GROQ_MODEL=openai/gpt-oss-20b
```

Setelah menyimpan:

```bash
php artisan config:clear
```

Buka **Catatan → detail catatan → Asisten belajar**, pilih bantuan, setujui pengiriman materi ke penyedia yang ditampilkan, lalu klik **Buat dengan AI**.

- Key hanya disimpan di server, jangan di-commit atau memakai awalan `VITE_`.
- Pemakaian dan kuota mengikuti akun penyedia; kuota gratis tidak berarti tanpa batas.
- Batas aplikasi: 20.000 karakter per catatan, 10 percobaan per pengguna per jam, satu permintaan aktif per pengguna.
- Hasil AI bersifat sementara, tidak mengubah catatan asli, dan tetap perlu diperiksa dengan materi sumber.
- Untuk mematikan fitur gunakan `STUDY_AI_ENABLED=false`.

Lihat [panduan Asisten Belajar](docs/study-assistant.md) untuk konfigurasi penyedia lain dan penjelasan privasi.

## Struktur folder

```text
kampuskit/
├── app/
│   ├── Console/         # Perintah aplikasi
│   ├── Http/            # Controller, middleware, request, resource
│   ├── Livewire/        # Komponen interaktif
│   ├── Models/          # Model dan relasi database
│   ├── Policies/        # Aturan akses
│   ├── Services/        # Logika aplikasi dan integrasi AI
│   └── Support/         # Pendukung navigasi dan modul
├── bootstrap/           # Bootstrap Laravel
├── config/              # Konfigurasi layanan dan fitur
├── database/            # Migration, factory, seeder
├── docs/                # Dokumentasi modul dan laporan pengujian
├── public/              # Entry point dan aset publik
├── resources/
│   ├── css/             # Styling aplikasi
│   ├── js/              # Interaksi browser
│   └── views/           # Template Blade
├── routes/              # Route web, admin, keamanan, dan console
├── storage/             # Runtime lokal (log, cache, unggahan)
└── tests/               # Pengujian Feature, Unit, dan JavaScript
```

Struktur mengikuti konvensi Laravel: route, controller, validasi, aturan akses, logika bisnis, dan tampilan dipisahkan sesuai tanggung jawab. `vendor/`, `node_modules/`, dan `public/build/` dibuat melalui instalasi/build, bukan file kode sumber yang harus disimpan ke Git.

## Pengujian

```bash
php artisan test --compact
npm run test
npm run build
```

Pengujian PHP menggunakan database SQLite sementara sesuai `phpunit.xml`, tanpa menghapus database lokal. Pengujian AI otomatis menggunakan HTTP fake; API key tidak diperlukan untuk menjalankan tes.

Validasi terakhir sebelum pengumpulan: **911 tes Laravel (6.171 assertions), 124 tes JavaScript, dan build Vite berhasil**. Hasil ini merupakan pemeriksaan otomatis pada versi tersebut, bukan jaminan tidak ada bug pada semua kondisi atau layanan eksternal.

## Penanganan masalah

| Masalah | Langkah |
| --- | --- |
| `Unknown database kampuskit` | Gunakan SQLite sesuai panduan, atau buat database MySQL dan atur koneksinya. Jalankan `php artisan config:clear`. |
| Tabel `sessions` belum ada | Pastikan database benar, kemudian jalankan `php artisan migrate`. |
| `Vite manifest not found` | Jalankan `npm ci` lalu `npm run build`. |
| Halaman tidak mengikuti perubahan `.env` | Jalankan `php artisan config:clear`, lalu muat ulang halaman. |
| AI belum aktif | Periksa pilihan penyedia dan key penyedia tersebut di `.env`. |
| Batas AI tercapai | Tunggu kuota pulih; batas aplikasi dan batas penyedia berlaku terpisah. |

## Dokumentasi lanjutan

- [Penyiapan administrator](docs/admin-setup.md)
- [Akademik dan nilai](docs/academic-records.md)
- [Asisten belajar AI](docs/study-assistant.md)
- [Scheduler](docs/scheduler.md)
- [Moderasi dan pencarian](docs/activation-and-search-report.md)

## Pengumpulan project

Gunakan tautan repository publik berikut pada form yang disediakan pengajar:

**https://github.com/rafialbani23-arc/kampuskit**

Form pengumpulan perlu diisi oleh mahasiswa sesuai identitas dan ketentuan kelas. Tautan form belum disertakan dalam repository ini.
