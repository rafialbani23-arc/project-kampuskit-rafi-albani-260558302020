# Livewire integration — local proof of concept

## Audit dan instalasi

Laravel 13.39.0, PHP 8.4.16, Composer 2.10.2, Vite 8.3.5, Tailwind 4, dan Alpine npm 3.17.x digunakan pada saat audit. Composer package Livewire **v4.4.8** menerima PHP ^8.1 dan Illuminate 10/11/12/13; platform requirements lokal lulus. Dry-run dan lock diff menunjukkan hanya `livewire/livewire` ditambahkan, tanpa update/penghapusan paket lama. Tidak ada dependency npm baru, platform bypass, migration, atau perubahan schema/data.

Instalasi memakai Composer `--no-scripts` agar post-update scripts yang memublikasikan aset/menulis guideline tidak mengubah file yang tidak terkait. Package discovery kemudian dijalankan eksplisit. Jangan menjalankan composer setup karena script project tersebut menjalankan migration.

## Alpine dan Vite

Audit menemukan Alpine hanya dimuat melalui `resources/js/app.js`, tanpa CDN atau script Blade tambahan. Registrasi data Alpine dipindahkan tanpa perubahan ke `register-alpine.js` agar dua entry dapat memakai fungsi registrasi yang sama:

- Halaman existing: `app.js` → Alpine npm → registerAlpine → Alpine.start().
- Halaman demo saja: `livewire-demo.js` → vendor Livewire ESM `{Livewire, Alpine}` → registerAlpine → Livewire.start(). Tidak ada Alpine.start() kedua pada jalur ini.

`config/livewire.php` menonaktifkan automatic asset injection. Prop layout `livewire=true` memilih **salah satu** entry Vite dan menyertakan `@livewireStyles` serta `@livewireScriptConfig`. Dashboard layout meneruskan prop, default false. Login/Register, dashboard, dan semua fitur existing mempertahankan bundle standalone, template/logika modul tidak dimigrasikan. Tidak ada `@livewireScripts` yang akan menambahkan salinan Alpine kedua.

Referensi resmi: https://livewire.laravel.com/docs/4.x/alpine#manually-bundling-alpine-in-your-javascript-build dan https://livewire.laravel.com/docs/4.x/installation . Setelah upgrade Livewire via Composer, **build Vite ulang** karena demo mengimpor ESM dari vendor.

## Counter lokal

URL: `/_dev/livewire`, nama route `dev.livewire`. Login terlebih dahulu. Route hanya didaftarkan pada environment local melalui routes/local.php, dan middleware menolak environment lain termasuk bila route cache local terbawa. Jangan membawa route cache hasil local ke production.

`IntegrationCounter` memeriksa environment local dan authentication dalam boot, sehingga guard juga berlaku pada hydration/update, bukan hanya render awal. Property count Locked mencegah penimpaan langsung dari client. Tombol hanya increment state komponen, bukan DB; refresh kembali 0. Livewire update memakai middleware web/CSRF bawaan. Route update bawaan framework tetap terdaftar di semua environment, tetapi komponen percobaan tidak bisa dipakai di luar local atau setelah logout.

Halaman menggunakan shell dashboard dan token Editorial Luxury tanpa menambah menu utama atau mengubah home. Fitur Tugas, Jadwal, Notes, Akademik, simulator, serta scheduler belum dimigrasikan ke Livewire.

## Verifikasi dan keterbatasan

Tests mencakup counter increment, locked state, local/auth guard saat hydration, hilangnya session, CSRF pada endpoint update, pemisahan entry layout, registrasi seluruh komponen Alpine, dan counter tanpa SQL mutasi. Semua tests memakai SQLite memori; tidak mengubah data development. Layout existing ditest untuk tidak memuat livewireScriptConfig maupun entry demo.

Build memisahkan Livewire ESM ke chunk demo; halaman existing tidak mengunduh bundle Livewire. Aset Livewire dapat memakai endpoint hash baru versi 4; pemeriksaan request langsung dari browser/Herd tetap diperlukan. Browser UI dan console belum diverifikasi langsung bila host browser tidak tersedia. Tidak mengklaim tes DOM end-to-end berdasarkan tests service/markup saja.

Uji manual: pastikan APP_ENV=local, jalankan build atau Vite dev server, login dan buka /_dev/livewire. Klik Tambah angka; periksa output/indicator loading dan Network POST. Coba theme/sidebar/profile untuk memastikan Alpine existing bekerja di halaman demo. Kembali ke login/dashboard/fitur existing dan periksa console terhadap duplicate Alpine. Pada production route demo harus 404. Tahap berikutnya membutuhkan instruksi pengguna sebelum migrasi fitur apa pun.

## Perubahan tahap 8.2

Halaman tugas kini opt-in ke entry Livewire yang sama melalui prop layout; `livewire-demo.js` tidak lagi khusus demo, walaupun nama file dipertahankan. Filter/daftar hasil server tugas dimigrasikan secara terbatas; card dan drag-and-drop tetap Alpine. Demo masih local-only. Halaman lain tetap standalone Alpine. Rincian batas DOM dan sinkronisasi ada di `livewire-task-filters.md`.
