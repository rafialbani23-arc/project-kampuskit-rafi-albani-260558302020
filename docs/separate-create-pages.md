# Form tambah pada halaman tersendiri

4 November 2026. Form tambah yang masih menyatu dengan daftar telah dipisahkan:

- `/budget/create`
- `/opportunities/create`
- `/events/create`
- `/forum/create`
- `/hotline/create`

Halaman tambah Tugas, Jadwal, Notes, semester, mata kuliah dan Marketplace sudah terpisah sebelumnya dan dipertahankan. Tombol pada shared campus heading kini menuju named route create, bukan anchor form. Daftar Peluang, Event, Forum dan Hotline kembali memakai seluruh lebar konten. Pengaturan anggaran bulanan dan balasan dalam diskusi tetap berada pada konteksnya; keduanya bukan tombol tambah record utama.

CreatePages berisi allowlist route/komponen. Controller menggunakan middleware auth dan pemeriksaan kesiapan modul. Lima komponen create mewarisi backend existing melalui CreatesOnSeparatePage; validasi, ownership, waktu dan pembatasan spam tidak disalin. Form Blade dipakai ulang bersama editor. Simpan berhasil melakukan redirect dan flash status; Batal berupa tautan ke daftar tanpa perubahan data.

Tidak ada migration, dependency, atau perubahan data development. Sepuluh tes baru mencakup guest, render, tautan kembali, pemisahan form dari daftar, validasi, ownership yang tidak bisa dipalsukan dan redirect. Semua pengujian memakai database SQLite testing terisolasi. Interaksi browser HTTP nyata belum diperiksa langsung pada halaman create baru.
