# Perbaikan hierarki dan kegunaan workspace

4 November 2026. Kelima saran diterapkan bersama:

1. Header halaman dipadatkan: padding dan heading lebih kecil, ilustrasi dashboard tetap ada dengan proporsi yang lebih ringkas.
2. Sidebar menggunakan label singkat Tugas, Catatan, Marketplace, Forum, dan Kontak darurat. Destination, title lengkap, pencarian dan active state existing tetap dipertahankan.
3. Tombol utama Tambah/Simpan menggunakan biru #2457C5 dengan teks putih. Edit menggunakan outline; Batal tetap berupa tautan. Semua handler, CSRF dan authorization existing tetap berjalan.
4. Harga marketplace dipisah dari status dan ditonjolkan dengan angka lebih besar. Deadline tugas menggunakan angka tabular, label dan border untuk keterlambatan; tidak hanya mengandalkan warna.
5. DashboardAgenda mengambil tugas belum selesai dalam urutan deadline existing, maksimal empat, serta jadwal milik pengguna pada hari Jakarta yang sama. Status kelas memakai WeeklyScheduleOverview existing agar aturan kelas berlangsung/berikutnya sama dengan jadwal mingguan. Statistik kelas adalah jumlah nyata. Kelas tanpa ruangan dan data kosong memiliki pesan yang jelas.

Dashboard agenda menggunakan dua query: jadwal hari ini dan tugas terbatas. Tampilan daftar kelas dibatasi empat, dengan jumlah kelas lain dan tautan menuju jadwal lengkap. Data tidak dicache atau ditulis; refresh mencerminkan perubahan status dan jadwal terbaru. Tidak ada schema/migration atau perubahan rumus akademik. Header tidak ditambahkan tombol cepat yang sebelumnya diminta dihapus.

Pengujian baru DashboardAgendaTest: deadline order dan tie ID, tugas selesai dikecualikan, ownership, hari Jakarta saat tanggal UTC berbeda, batas akhir kelas, kelas berikutnya, daftar terbatas, jumlah query dan perubahan data/empty state. Full suite: 757 Laravel (4.890 assertions), 109 JavaScript, production build berhasil. Review visual memakai snapshot data sintetis, bukan mutasi database development.

Review browser: 186 kombinasi snapshot (31 halaman × 375/768/1440px × light/dark) selesai tanpa overflow halaman atau JavaScript error. Dashboard mobile light dan desktop dark ditinjau langsung; pada polesan akhir warna ikon statistik disamakan dengan accent dan tinggi label diseragamkan agar angka tetap sejajar. Interaksi CRUD melalui HTTP nyata dan pengujian perangkat fisik belum dijalankan ulang; backend diuji pada SQLite testing terisolasi.
