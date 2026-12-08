# Penyempurnaan UI/UX KampusKit

Tanggal: 2 November 2026. Arah: **Modern Editorial Campus SaaS**.

## Audit dan keputusan desain

Audit mencakup welcome, autentikasi, shared shell, dashboard, tugas/Kanban, jadwal, catatan/rating, akademik/IPK/simulator/grafik, notifikasi, serta delapan modul kehidupan kampus. Rencana sebelum implementasi tersedia di `docs/ui-ux-refinement-plan.md`.

Masalah utama bukan kekurangan dekorasi, melainkan pengulangan: slogan editorial yang tidak membantu pekerjaan, kotak bersarang, ikon tanpa fungsi, serta pola dua panel yang sama untuk kebutuhan berbeda. Perbaikan mempertahankan identitas cream, burgundy, forest dan gold; tidak mengganti palet, font, atau teknologi.

- **Hierarki:** Playfair Display menandai judul halaman dan bagian editorial. DM Sans dipakai untuk data, label, daftar dan kontrol. Judul tidak bersaing dengan angka, metadata, dan tombol.
- **Ruang:** skala 4/8/12/16/24/32/48/64 dan radius yang terkontrol menyatukan form, daftar dan panel. Border tipis menggantikan kebutuhan shadow besar. Floating menu tetap memiliki kedalaman ringan.
- **Navigasi:** wordmark, kelompok menu dan active state diperjelas; topbar lebih tenang. Struktur mobile drawer, focus trap, overlay, Escape dan state Alpine dipertahankan.
- **Bahasa:** deskripsi menjelaskan pekerjaan yang dapat dilakukan, bukan menjanjikan pengalaman abstrak. Empty state singkat dan jujur. Dashboard mengarah ke fitur yang memang tersedia dan tidak lagi menyebutnya “Segera Hadir”.
- **Aksesibilitas:** struktur tabel transaksi menggunakan caption dan header; area scroll dapat difokuskan. Batas input memiliki kontras minimal 3:1 pada background/surface kedua tema. Token teks existing tetap diuji terhadap WCAG AA. Focus indicator dan reduced motion dipertahankan. Ini bukan sertifikasi aksesibilitas menyeluruh.

## Layout sesuai pekerjaan

| Area | Keputusan dan alasan |
| --- | --- |
| Dashboard | Statistik sebagai satu strip ringkasan; kolom sekunder lebih ringan agar pekerjaan utama mudah ditemukan. Dekorasi hero/empty state dikurangi. |
| Tugas, jadwal, catatan | Polesan heading, field, badge, jarak dan bahasa. Struktur Kanban, weekly schedule, library, rating dan editor dipertahankan. |
| Akademik | Tipografi dan kontrol konsisten; copy ringkas. Perhitungan, grafik dan simulator tetap menggunakan implementasi existing. |
| Anggaran | Buku transaksi berbentuk tabel dengan angka rata kanan; scroll lokal pada mobile, bukan overflow seluruh halaman. |
| Peluang | Baris editorial memudahkan pemindaian judul, organisasi dan deadline. |
| Event | Kartu bertanggal menggunakan waktu dari record existing; berbeda dari daftar peluang. |
| Marketplace | Galeri responsif, placeholder kategori jika tidak ada foto, deskripsi dapat dibuka dengan native details. Tidak mengarang gambar produk. |
| Forum | Daftar topik dan thread memiliki hierarki tersendiri; tidak menyerupai katalog barang. |
| Hotline | Direktori kontak dengan tindakan telepon yang jelas; tidak menambah nomor layanan. |
| Pengaturan/pengingat | Bagian akun dan preferensi lebih terstruktur; seluruh kontrol existing dipertahankan. |
| Welcome/autentikasi | Halaman awal tidak lagi menampilkan starter Laravel; branding dan penjelasan fitur faktual. Form autentikasi mengikuti bahasa visual yang sama. |

## Komponen dan file

Komponen baru: `resources/views/components/workspace/page-heading.blade.php`, digunakan pada shared campus page. Sistem visual berada di `resources/css/app.css` dan `resources/css/campus.css`.

Shared shell: `components/dashboard-layout`, `components/dashboard/{brand,sidebar,topbar,card,empty-state}`, `components/auth-layout`.

Halaman: `welcome`, `dashboard`, `auth/{login,register}`, `campus/{page,budget,discovery,marketplace,forum,hotline,reminders,settings}`. Penyesuaian teks/style juga menyentuh view tugas, jadwal, catatan, akademik serta view Livewire terkait. Daftar perubahan lengkap dapat dilihat melalui `git diff --name-only`.

Pengujian baru: `tests/Feature/UiRefinementTest.php`. Ekspektasi teks di AuthEditorialTest, DashboardTest, KanbanTest dan NotesLibraryTest diperbarui tanpa menghapus cakupan pengujian. `tests/JavaScript/dashboard-contrast.test.mjs` memeriksa token berlapis dan kontras batas kontrol.

## Keamanan perubahan

Tidak ada perubahan pada `app/`, `routes/`, `database/` maupun `resources/js/`. Tidak ada dependency, migration, seeder, perubahan formula, atau mutasi database development. Atribut interaksi `wire:*`, x-data/model/ref/show/for dan event click/submit/keydown dibandingkan dengan baseline Git `18c9927`: tidak ada perbedaan. Ini melengkapi pengujian regresi, bukan pengganti pengujian interaksi.

Seluruh fixture visual berasal dari SQLite `:memory:` dan data sintetis. Request fetch pada review snapshot diblokir agar tidak dapat menulis ke aplikasi development. Native confirmation tetap menggunakan mekanisme existing.

## Pengujian otomatis

- `php artisan test`: **721 lulus, 4.597 assertions**.
- `npm run test`: **109 lulus**, termasuk kontras teks dan dua tes kontras batas kontrol baru.
- `npm run build`: **berhasil**.
- `git diff --check`: tidak ada masalah whitespace.

## Browser dan batas verifikasi

Chrome headless menyelesaikan **186 kombinasi tampilan** (31 halaman × 375/768/1440px × light/dark): tidak ada overflow halaman, JavaScript error yang tertangkap, atau tema yang tidak sesuai. Tambahan **28 pemeriksaan sidebar mobile** lulus: buka, tutup lewat overlay, Escape, dan fokus kembali ke tombol menu. Total 214 pemeriksaan, 0 kegagalan. Snapshot menggunakan asset production lokal dan JavaScript existing, dengan data sintetis dari pengujian terisolasi.

Review screenshot dilakukan pada contoh dashboard desktop, login mobile dark, notes mobile dark, academic desktop, event desktop, marketplace desktop dark dan budget mobile. Pemeriksaan geometri mencakup seluruh dokumen, bukan hanya bagian screenshot. Bug overflow budget mobile diperbaiki dengan membatasi grid dan containing block area tabel; body tidak dipaksa menyembunyikan overflow.

Yang belum dibuktikan oleh snapshot: request Livewire/CRUD nyata melalui HTTP, upload gambar, native dialog OS, password manager/autofill lintas browser, pembacaan screen reader, dan pengujian Safari/iOS/Android nyata. Perilaku server dan state existing tetap dicakup suite otomatis. Sebelum rilis, lakukan smoke test manual create/edit/delete dengan data uji, pencarian/filter/pagination, drag-and-drop, rating, simulator, serta buka/tutup menu dan ganti tema setelah navigasi.

Dashboard jadwal/aktivitas belum memiliki agregasi backend pada baseline; UI menjelaskan keterbatasan tersebut dan mengarahkan ke modul terkait. Tidak ditambahkan data palsu atau query baru demi mengisi ruang.
