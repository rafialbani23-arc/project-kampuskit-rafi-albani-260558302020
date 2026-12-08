# Pembatasan tambah dan perbaikan sidebar

7 Desember 2026. Pengguna mengonfirmasi bahwa penambahan kontak, tugas, dan jadwal kuliah hanya untuk admin. Aturan ini menggantikan izin penambahan data pribadi pada revisi sebelumnya.

## Kewenangan

TaskPolicy dan SchedulePolicy kini mensyaratkan admin untuk create. Controller, Form Request, CreateTask, dan ResourceForm menggunakan policy yang sama. Hotline melindungi route create, mount/hydration komponen create, serta aksi save baru pada komponen daftar. Siswa tidak dapat melewati pembatasan dengan membuka URL, mengirim POST, atau memalsukan role/user_id.

Tombol tambah pada daftar/dashboard mengikuti izin server. Admin tetap dapat menggunakan route dan validasi existing. Penugasan resmi kepada mahasiswa tetap melalui menu administrasi existing. Revisi ini tidak menambahkan sistem pembagian jadwal baru atau mengubah ownership data. Membaca data lama, progres tugas, serta izin edit/hapus data lama yang sebelumnya sah tetap dipertahankan; pembatasan baru khusus penambahan.

## Navigasi

Drawer mobile sebelumnya selalu dimulai dengan `sidebarOpen: false` pada dokumen baru. Karena navigasi memakai permintaan halaman biasa, memilih menu Akun & bantuan membuat drawer menutup lagi. Tidak ditemukan kebutuhan untuk mengganti integrasi Livewire/Alpine.

Komponen dashboard bersama menyimpan keadaan drawer dan posisi gulir satu kali di sessionStorage ketika tautan sidebar dipilih. Keadaan dipulihkan hanya untuk tujuan origin/path yang sesuai dan maksimal 15 detik. Klik tab baru, modifier keyboard, download, tautan eksternal, data kedaluwarsa, atau storage yang diblokir tidak mengganggu navigasi. Desktop tetap memakai preferensi collapse existing. Fokus menu aktif dipulihkan pada frame berikutnya agar atribut inert sudah dilepas; Escape mengembalikan fokus ke hamburger. Overlay dan penutupan manual tetap berfungsi.

## Penyederhanaan menu

Pengajuan dan keamanan tidak dihapus, tetapi dikeluarkan dari sidebar utama. Pengaturan menjelaskan dua fungsi tersebut:

- Koreksi data & laporan: memantau tanggapan admin atas koreksi semester/nilai dan laporan konten. Pengajuan tetap berasal dari detail data/konten terkait.
- Password & keamanan: penggantian password dan akses pengaturan autentikasi dua langkah.

Tautan untuk fitur yang memerlukan migration baru hanya ditampilkan setelah schema tersedia, sehingga development yang belum menerapkan migration tidak menampilkan menu yang belum dapat dipakai. Dropdown profil menuju Pengaturan akun. Tombol Perbarui ringkasan akademik dihapus; angka tetap berasal dari kalkulator existing ketika halaman dibuka.

## File utama

- `app/Policies/{TaskPolicy,SchedulePolicy}.php`
- `app/Http/Controllers/CampusRecordCreateController.php`
- `app/Livewire/Campus/{Hotline,HotlineCreate}.php`
- `resources/js/dashboard.js`
- Views sidebar, topbar, dashboard, tasks/index, schedules-index, semesters-index, campus/page, hotline, settings, serta reviews/index.
- `resources/css/app.css` untuk jarak bagian bantuan Pengaturan.
- `tests/Feature/StudentCreationAccessTest.php`, fixtures create yang kini memakai admin, dan tes JavaScript navigasi.

Tes existing tidak dihapus. Fixture validasi/create beralih memakai peran admin yang kini diizinkan; enam tes baru secara eksplisit memastikan mahasiswa ditolak pada HTTP/Livewire, admin tetap bisa membuat data, data lama tetap dapat dibaca, tombol tidak tampil bagi siswa, serta utility tidak muncul sebelum migration. Tes pembatasan kiriman forum dibekukan waktunya agar tidak melewati jendela satu menit ketika mesin lambat; aturan aplikasi tidak diubah.

## Hasil verifikasi

- Laravel: 839 tes / 5596 assertions lulus.
- JavaScript: 114 tes lulus, termasuk perpindahan sidebar, scroll, state kedaluwarsa, desktop collapse, dan waktu pemulihan fokus.
- Production build berhasil; git diff --check lulus.
- Browser aplikasi uji dengan SQLite sintetis: drawer tetap terbuka setelah Dashboard → Pengaturan → Kontak Darurat pada mobile/tablet; posisi gulir bertahan. Fokus berada pada tautan menu aktif dan Escape menutup serta mengembalikannya ke hamburger. Desktop tetap terbuka dan tidak collapse setelah navigasi.
- Lebar 375, 768, dan 1440 diperiksa tanpa overflow pada alur terkait. Tombol tambah kontak tidak muncul pada mahasiswa dan log browser tidak menunjukkan error pada alur yang diperiksa.
- Pengujian browser menggunakan database `/tmp/kampuskit-two-role-browser.sqlite`; tidak menggunakan akun development asli. Server sementara dan tab pengujian ditutup.
- Seluruh 28 tabel development identik berdasarkan jumlah record dan hash isi dibanding baseline pemeriksaan. SQLite integrity_check OK. Tidak menjalankan migration development, seeder, atau penghapusan data.

Dua migration keamanan/pengajuan dari tahap sebelumnya tetap Pending dan tidak diterapkan dalam perbaikan ini. Tidak ada migration atau dependency baru pada tahap ini.
