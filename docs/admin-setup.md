# Admin KampusKit

## Fitur

Login user dan admin memakai `/login` dan guard web Laravel yang sama. Admin diarahkan ke `/admin`, sedangkan user ke `/dashboard`. Tautan Panel admin hanya muncul untuk admin. Dashboard admin berisi ringkasan akun dan direktori nama/email/peran dengan pencarian dan pagination; tidak ada endpoint pengubahan peran melalui web.

Role disimpan pada `users.role`, default `user`, dengan nilai admin ditetapkan melalui server. `role` tidak termasuk fillable atau validasi registrasi/profil. Gate `access-admin` melindungi seluruh route admin. Tidak ada Gate::before atau bypass global: kepemilikan tugas, jadwal, private notes, dan akademik tetap berlaku juga terhadap admin.

## Migration dan aktivasi

Migration baru: `2026_11_04_110000_add_role_to_users_table.php`. Kolom string `role` memiliki default `user` dan index. Akun existing tetap menjadi user sampai ditetapkan secara eksplisit.

Migration development diterapkan pada 4 November 2026 setelah persetujuan eksplisit pengguna, batch 9. Akun yang ditentukan pengguna sudah dipromosikan melalui command server. Catatan backup dan pemeriksaan tersedia di `docs/admin-activation-report.md`.

Setelah migration disetujui dan diterapkan, gunakan:

```sh
php artisan kampuskit:make-admin email-akun-terdaftar
```

Command hanya mempromosikan akun existing, tidak membuat akun atau mengganti password. Command aman diulang, memvalidasi email dan menolak saat kolom role belum tersedia. Akun yang dipromosikan memakai password lamanya. Login ulang melalui `/login` untuk masuk panel admin, atau buka `/admin` dari sesi yang masih aktif.

## Validasi

765 tes Laravel (4.953 assertions), 109 tes JavaScript, dan production build lulus. Tes baru meliputi default user, akses guest/user/admin, login/logout dan redirect, registrasi/profil tidak bisa menaikkan role, pencarian/pagination, escaping, privasi record milik pengguna lain, serta command idempotent dan kredensial tidak berubah. Database testing terisolasi; tidak ada perubahan password/data development pada tahap implementasi.

Tampilan browser panel admin dan alur login dengan akun development belum diuji langsung. Tahap berikutnya dapat menambah moderasi katalog/forum atau manajemen akun setelah hak akses yang diperlukan ditentukan. Tidak ada fitur moderasi/destructive account management yang ditambahkan diam-diam.
