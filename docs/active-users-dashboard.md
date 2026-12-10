# Pengguna aktif di dashboard

Panel Livewire `ActiveUsers` menggunakan service `ActiveWorkspaceUsers` untuk membaca sesi database existing. Akun dianggap aktif jika memiliki sesi dengan last_activity dalam 300 detik terakhir. Pengguna yang sedang mengirim request dashboard juga dihitung meskipun sesi request itu belum disimpan oleh middleware. Ini adalah indikator aktivitas terbaru, bukan deteksi tab browser terbuka secara real-time.

Query EXISTS menghitung satu akun sekali meskipun memiliki banyak sesi, mengecualikan sesi guest, timestamp masa depan dan akun yang sudah dihapus. Daftar dibatasi delapan nama depan, disertai jumlah akun lainnya. Tidak ada IP, email, user-agent, payload atau session ID yang dikirim ke UI. Data tidak ditulis ulang dan tidak ada migration baru. Jika driver bukan database atau tabel/connection tidak mendukung query tersebut, panel menampilkan informasi belum tersedia, tanpa angka palsu.

Panel diperbarui setiap 60 detik hanya ketika terlihat melalui `wire:poll.visible.60s`. Komponen memeriksa autentikasi pada setiap render. Dashboard kini memilih bundle Livewire/Alpine existing, tanpa memuat standalone Alpine kedua kali; test pemilihan asset diperbarui sesuai kebutuhan baru.

Pengujian baru: deduplikasi, expiry dan batas lima menit, sesi dihapus, guest, timestamp tidak valid, daftar dibatasi, jumlah query, escaping nama, privasi atribut, autentikasi dan fallback penyimpanan. Database testing terisolasi. Pemeriksaan browser multi-akun melalui HTTP belum dilakukan.
