# Scheduler deadline KampusKit

Command `kampuskit:sync-deadlines` memproses seluruh pengguna dalam batch 100, lalu memanggil `SyncTaskDeadlineNotifications::forUser()` yang juga dipakai middleware workspace. Service tersebut memproses tugas dalam batch 100 dan menentukan kategori besok, hari ini, atau terlewat berdasarkan Asia/Jakarta. Tugas selesai dan tugas tanpa deadline tidak menghasilkan pengingat.

UUID deterministik dan primary key tabel notifications mencegah duplikasi pengguna/tugas/kategori/tanggal yang sama. Menjalankan command ulang tidak mereset status sudah dibaca atau mengubah tugas. Pengingat baru dapat muncul pada tanggal berikutnya sesuai aturan yang sudah ada.

Jadwal didaftarkan di `routes/console.php`: setiap hari pukul **06.00 Asia/Jakarta**. `withoutOverlapping()` memakai cache lock Laravel agar eksekusi scheduler sebelumnya tidak ditumpuk. Cache database yang tersedia di aplikasi mendukung lock ini. Middleware tetap menjadi fallback saat dashboard, Kanban, Weekly Schedule, atau Notification Center dibuka.

## Menjalankan di Laravel Herd pada macOS

Buka terminal pada direktori KampusKit dan jalankan:

```sh
php artisan schedule:work
```

Biarkan terminal dan proses tersebut tetap berjalan. Worker memeriksa jadwal setiap menit; command deadline hanya dieksekusi ketika waktunya 06.00 Asia/Jakarta. Herd melayani website, tetapi tidak menjalankan worker scheduler ini secara otomatis. Mac yang tidur atau terminal yang ditutup tidak menjalankan jadwal tersebut. Tidak ada eksekusi susulan otomatis untuk jadwal yang terlewat; middleware tetap memperbarui notifikasi saat workspace dibuka.

Hentikan worker dengan `Ctrl+C`. Tidak ada LaunchAgent, cron, atau background service permanen yang dipasang.

Untuk pemeriksaan langsung tanpa menunggu pukul 06.00:

```sh
php artisan kampuskit:sync-deadlines
```

Untuk melihat konfigurasi jadwal:

```sh
php artisan schedule:list
php artisan schedule:list --timezone=Asia/Jakarta
```

Jika `schedule:list` menampilkan `0 23 * * *`, waktu tersebut ditampilkan dalam timezone aplikasi UTC dan setara dengan pukul 06.00 Asia/Jakarta. Opsi `--timezone=Asia/Jakarta` menampilkan jadwal lokal sebagai `0 6 * * *`.

Command menampilkan jumlah pengguna yang diperiksa, notifikasi baru, dan kegagalan. Jika satu pengguna gagal diproses, pengguna lain tetap dilanjutkan, detail dicatat ke log, dan exit code akhir bukan nol. Command tidak membuat atau menjalankan migration.
