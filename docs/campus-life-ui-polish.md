# Perapian Kehidupan Kampus

4 November 2026. Cakupan: Magang & Beasiswa, Event & Lomba, Marketplace, Anggaran Kos dan Forum Diskusi.

Penyesuaian hanya markup/class presentasi dan CSS: filter menggunakan grid responsif, tombol aksi konsisten, judul dan metadata memiliki ukuran serta line-height seragam. Daftar peluang/event/forum diberi batas dan padding agar tiap record terpisah. Konten detail dan thread forum dibedakan dari daftar; form editor existing digunakan ulang. Anggaran menampilkan ringkasan dalam panel dengan angka tabular serta tabel yang tetap dapat digeser pada mobile. Rasio asli foto dan ringkasan deskripsi marketplace tetap dipertahankan.

Tidak ada perubahan pada route, controller, validation, ownership, model, query atau database. Semua tautan edit khusus, aksi Livewire dan konfirmasi hapus dipertahankan.

Validasi: 61 tes Laravel terkait (426 assertions), 109 tes JavaScript dan production build lulus. Pemeriksaan Chrome headless pada lima snapshot data sintetis × tiga ukuran (375/768/1440px) × light/dark: 30 kondisi. Snapshot tidak menjalankan mutasi HTTP development.
