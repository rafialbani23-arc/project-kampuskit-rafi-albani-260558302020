# Perapian layout desktop dan mobile

4 November 2026. Perubahan terpusat di `resources/css/responsive-polish.css`, diimpor melalui app.css. Selector dibatasi pada shell aplikasi dan auth agar tidak mengubah kontrak interaksi. Tidak ada perubahan controller, policy, route, model, schema atau data development.

## Perubahan

- Lebar konten dan padding tepi seragam, breadcrumb panjang dipotong secara visual agar tidak mendesak tombol topbar.
- Tombol header mobile disusun penuh mengikuti lebar konten; urutan tombol tetap seperti sebelumnya.
- Kanban memakai satu kolom pada mobile, dua kolom pada layar menengah, tiga ketika ruang desktop mencukupi. Dashboard pada laptop kecil menempatkan panel sekunder dalam grid dua kolom di bawah panel utama.
- Form mobile memakai satu kolom, padding 20px, jarak field konsisten dan teks kontrol 16px untuk mengurangi zoom otomatis iOS. Planning panel editor dipisah border horizontal saat bertumpuk.
- Tabel tetap memakai region scroll yang dapat difokuskan, bukan membuat seluruh halaman melebar. Numeric column mempertahankan tabular numbers dan format mata uang.
- Tombol, pagination, label, error/hint, serta panel admin disesuaikan pada layar kecil; tidak ada body overflow:hidden untuk menyembunyikan masalah.

## Cakupan dan validasi

Inventori UiRefinementTest diperluas menjadi 48 halaman: welcome, login/register, dashboard, tugas, jadwal, notes, akademik/simulator, notifikasi, modul kampus, semua create/edit baru dan panel admin. Fixture memakai SQLite memory dan data sintetis; akun admin dibuat hanya pada database testing.

Full Laravel: 765 tes, 5.003 assertions lulus. JavaScript: 109 tes lulus. Production build berhasil. Pemeriksaan visual Chrome headless menggunakan asset production lokal; request mutasi network diblokir. Snapshot mobile form tambah tugas dan admin dark ditinjau langsung. Pengujian Safari/iOS/Android fisik dan seluruh CRUD via HTTP nyata belum dilakukan ulang.

Hasil akhir Chrome: 320 kondisi tampilan lulus pada 48 halaman (375/768/1440px untuk semua halaman; 320/1024px tambahan untuk delapan halaman utama), dengan kedua tema. Tidak ada overflow halaman atau JavaScript error tertangkap. Sebanyak 45 pemeriksaan sidebar mobile menggunakan input klik dan Escape melalui CDP lulus, termasuk buka, tutup overlay dan pengembalian fokus. Screenshot Tugas desktop dark juga ditinjau langsung.
