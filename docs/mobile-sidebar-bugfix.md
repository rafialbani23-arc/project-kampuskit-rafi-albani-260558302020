# Mobile sidebar navigation — bugfix

Tanggal: 2 November 2026 (Asia/Jakarta).

## Akar masalah dan bukti

`WorkspaceIndex::queryString()` mendaftarkan tujuh path nested: filters.q, course_name, visibility, sort, min_rating, tab dan day. Sebelumnya property filters dimulai sebagai array kosong. mount hanya mengisi key dari URL; resetFilters menyisakan tab saja dan chooseTab menghapus visibility.

Akibatnya beberapa path URL-bound tidak ada di snapshot komponen. Pembacaan JavaScript menghasilkan undefined. Pada startup sinkronisasi URL Livewire 4.4.8 terjadi `Uncaught SyntaxError: "undefined" is not valid JSON`. Inisialisasi client gagal sehingga sidebar global tidak berfungsi, walaupun tombol dan handler shared layout sudah benar.

Reproduksi sebelum perbaikan dengan Chrome headless, HTML hasil route Laravel menggunakan SQLite :memory: dan bundle production asli:

| Route snapshot | Sebelum perbaikan |
|---|---|
| Dashboard | Menu dapat dibuka, tanpa error |
| Tasks index/create/edit | Menu dapat dibuka, tanpa error |
| Schedules index | Menu tidak terbuka; error JSON undefined |
| Notes index | Menu tidak terbuka; error JSON undefined |
| Academic index | Menu tidak terbuka; error JSON undefined |
| Notifications | Menu dapat dibuka, tanpa error |

Halaman yang memakai WorkspaceIndex terpengaruh, termasuk daftar mata kuliah di detail semester melalui class yang sama. Bug Dashboard/Tasks tidak direproduksi pada snapshot yang diuji; tidak menganggap semua halaman sebelumnya gagal. Halaman Tambah memakai form component dan tidak mendaftarkan alias URL WorkspaceIndex, sehingga tidak terkena error ini.

## Audit pembanding

- Semua halaman memakai dashboard-layout/sidebar/topbar bersama. Tombol berada di luar ancestor wire:id; bukan subtree daftar yang di-morph.
- Layout memilih tepat satu entry module: dashboard memakai app.js (standalone Alpine); halaman Livewire memakai livewire-demo.js (Livewire ESM + Alpine bawaan).
- inject_assets=false; satu Alpine.start atau Livewire.start per entry, tanpa CDN Alpine kedua atau wire:navigate. Tidak ada bukti duplicate Alpine initialization.
- CSS sidebar z-index 50, overlay 40, topbar 30. Klik native hit-test pada browser setelah fix berhasil. Tidak mengubah z-index, overlay, handler, breakpoint, design tokens atau dark mode.
- public/hot menunjuk Vite development yang aktif. Endpoint app.js diperiksa read-only dan mengimpor registerAlpine sebelum Alpine.start. Vite tidak diubah; production snapshots dipakai agar reproduksi deterministik dan tidak mengirim request ke development.

## Perbaikan terkecil

Hanya logika state presentasi di `app/Livewire/WorkspaceIndex.php`:

1. DEFAULT_FILTERS mendefinisikan seluruh path URL-bound; sort menggunakan newest dan tab mine sesuai default existing.
2. Initial query parameters digabung dengan defaults, bukan menggantikan seluruh array.
3. Reset filter mengembalikan seluruh defaults sambil mempertahankan tab aktif.
4. Perpindahan tab mengosongkan visibility, tidak menghapus key.
5. Jalur fallback invalid-filter juga menggunakan defaults yang lengkap.

Tidak menangkap/menyembunyikan exception browser, tidak memodifikasi vendor, tidak menambah hamburger per halaman, dan tidak mengubah authentication/authorization, business validation/query sorting rules, schema atau dependency.

## File

- `app/Livewire/WorkspaceIndex.php`
- `tests/Feature/MobileSidebarTest.php`
- `docs/mobile-sidebar-bugfix.md`
- Generated output `public/build` diperbarui melalui build.

## Regression tests dan hasil

| Pemeriksaan | Hasil |
|---|---|
| PHP targeted sidebar | 4 tes / 97 assertions lulus |
| Full `php artisan test` | **675 tes / 4309 assertions lulus** |
| `npm run test` | **104 tes lulus**, 0 gagal |
| `npm run build` | **Berhasil** |
| Chrome headless fixture interactions | **24 kombinasi route/viewport lulus**, tanpa JavaScript error |

Tes PHP mencakup delapan route, satu sidebar/tombol/satu module entry, tombol di luar Livewire subtree, entry bundle sesuai mode, serta seluruh path filter tetap ada setelah mount/reset/tab switch. Suite JavaScript existing mencakup state drawer, focus trap/restore, breakpoint cleanup, theme dan desktop collapse.

Snapshot HTML dapat dibuat ulang melalui `KAMPUSKIT_SIDEBAR_FIXTURES=1 php artisan test tests/Feature/MobileSidebarTest.php`; output opsional di /tmp, memakai fixture testing, bukan data development. Pemeriksaan Chrome memakai built assets, bukan server development. Setelah HTML dibuat, request fetch diblokir untuk mencegah mutasi/backend calls.

Browser host CUA tidak tersedia, tetapi fallback Chrome headless melalui CLI/CDP berhasil. CDP menetapkan viewport tepat 375, 768 dan 1440px dan mengirim mouse/key input native pada Dashboard, Tasks index/create/edit, Schedules, Notes, Academic dan Notifications. Pada mobile: drawer visible di x=0, overlay terlihat, close button/overlay/Escape menutup. Pada desktop: tombol mengubah collapsed state tanpa membuka mobile drawer. Theme toggle berubah pada setiap halaman, tanpa error JavaScript. Percobaan dump-dom awal memakai minimum window Chrome 500px/virtual timer; bukan hasil final viewport yang diklaim. Hasil final menggunakan CDP dan waktu nyata.

## Batas verifikasi dan manual check

Browser tests di atas benar-benar menjalankan bundle dan klik, tetapi pada snapshot terisolasi. Belum menguji transaksi AJAX/filter Livewire terhadap server atau navigasi authenticated HTTP di perangkat pengguna. Tidak mengklaim transaksi server/morphing setelah request berhasil diuji browser hanya dari snapshot. Pengujian server/action/hydration berjalan di suite Laravel.

Untuk verifikasi aplikasi berjalan:

1. Reload halaman agar snapshot lama sebelum fix tidak dipakai kembali. Pada viewport 375/768px buka tiap route di atas.
2. Buka hamburger, tutup lewat X/overlay/Escape; ulangi setelah memilih menu lain. Cek tidak ada console error JSON/Alpine.
3. Pada Jadwal/Notes ubah search/filter, pindah pagination/tab, tunggu response, kemudian buka/tutup menu lagi. Pada Academic coba refresh ringkasan lalu menu.
4. Ubah dark mode dan reload; ulangi navigasi. Pada 1440px cek sidebar collapse/expand dan link.
5. Gunakan keyboard Tab/Shift-Tab/Escape dan perangkat sentuh; pastikan fokus kembali ke tombol dan konten belakang inert hanya saat drawer terbuka.

Tidak ada akses mutasi ke database development; fixture Laravel memakai SQLite :memory:. Tidak menjalankan migration atau menginstal dependency.
