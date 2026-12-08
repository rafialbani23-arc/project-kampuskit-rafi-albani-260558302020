# Halaman edit terpisah

4 November 2026. Semua tombol Edit pada daftar modul kampus sekarang membuka halaman tersendiri. Tugas, Jadwal, Notes, semester/mata kuliah dan Marketplace sebelumnya sudah menggunakan halaman terpisah dan tetap dipertahankan. Pengaturan tetap menggunakan halaman pengaturan khususnya.

Route baru (seluruhnya auth):

- `/budget/{record}/edit`
- `/opportunities/{record}/edit`
- `/events/{record}/edit`
- `/hotline/{record}/edit`
- `/forum/{record}/edit`
- `/forum/replies/{record}/edit`

Registry `App\Support\Campus\EditPages` membatasi model/komponen tujuan. Controller memeriksa ownership dan Gate sebelum render. Komponen editor mengulang pemeriksaan ownership saat mount melalui metode edit existing; ID edit tetap Locked. Penyimpanan memanggil logika induk existing agar validation, pembatasan spam, tanggal, dan authorization tidak diduplikasi. Setelah berhasil menyimpan, redirect dan flash pesan menuju daftar. Batal berupa link tanpa perubahan data.

Form Blade diekstrak ke `campus/forms` dan digunakan ulang untuk form tambah di halaman daftar serta form edit khusus. Tidak ada migration atau perubahan schema. Tidak ada mutasi data development.

Pengujian khusus: 12 kasus parameterized mencakup enam editor, guest, ownership, prefill, validasi, simpan, redirect dan isolasi data pengguna lain. Tampilan browser halaman editor baru belum diverifikasi secara langsung.
