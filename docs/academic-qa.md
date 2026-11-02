# QA Modul Akademik & IPK

Audit 30 Oktober 2026. Mencakup instruksi yang diterima sampai bagian aksesibilitas; pesan pengguna terpotong setelah kata “Kon”. Tidak ada fitur baru, migration development, dependency, perubahan formula, atau mutasi data development.

## Hasil

- `php artisan test --compact`: **543 passed**, 3.462 assertions.
- `npm run test:ui`: **86 passed**, 0 failed.
- `npm run build`: berhasil.
- PHP CLI 8.4.16 dan Composer 2.10.2 tersedia.
- Database pengujian SQLite `:memory:`; session array. Seluruh fixture dibuat hanya pada database terisolasi.

## Temuan dan perbaikan

1. **Detail grafik saat hover:** handler mouseleave pada setiap titik menyembunyikan detail saat pointer bergerak menuju panel detail. Handler dipindah ke batas section grafik agar detail tetap tersedia saat pointer berada dalam konteks grafik/panel/tabel. Escape kini tetap menutup detail walaupun titik masih mendapat fokus, sampai pengguna memasuki atau memfokuskan titik lagi. Perubahan pada `components/academic/progress.blade.php` dan `academic-progress.js`; regression test untuk dismissal ditambahkan. Interaksi pointer aktual belum diuji di browser.
2. **Batas input akademik:** border memakai token dekoratif yang terlalu dekat dengan warna surface untuk identifikasi kontrol. Input/select/textarea akademik sekarang menggunakan token readable; state invalid memakai accent ink. Kontras token terhadap surface sudah teruji. Perubahan dibatasi pada academic workspace.
3. **Focus select/textarea:** focus ring akademik eksplisit memakai accent-hover agar konsisten dengan kontrol lain. Tidak mengandalkan indikator browser default.

## Integrasi dan perhitungan

Regression test `AcademicQaIntegrationTest.php` melakukan alur HTTP: guest membuka overview → login dengan intended redirect → membuat/edit semester → menambah mata kuliah → mengubah grade/SKS → menghapus mata kuliah. Pada setiap perubahan, angka dibandingkan pada overview, kartu, detail, progres dan dua endpoint simulator.

Contoh validasi: A 2 SKS + C 1 SKS = mutu 10, SKS dinilai 3, IP tampilan 3.33. Simulator target 3.50 dengan rencana 1 SKS membutuhkan 4.00, membuktikan mutu asli dipakai (bukan 3.33 × 3). Mengubah A menjadi E tetap memasukkan 2 SKS ke denominator, menghasilkan 0.67. Mengubahnya ke grade null mengeluarkan SKS dari denominator walaupun SKS menjadi 6, menghasilkan 2.00. Menghapus nilai terakhir menghasilkan null/Belum tersedia tanpa pembagian nol. Angka grafik, kartu, overview, detail dan simulator konsisten.

Suite perhitungan yang ada tetap lulus untuk seluruh enum A–E, IPK tertimbang lintas semester, pembulatan final half-up, urutan kronologis, carry-forward kumulatif pada semester tanpa nilai, tren, semester kosong, target batas/impossible/already-secured, dan presisi di dekat batas tampilan. Tidak ada perubahan rumus atau mapping.

## Keamanan dan data

Suite existing tetap menguji auth seluruh resource/simulator, policy pemilik, 404 lintas pengguna, scoped binding salah semester (termasuk sesama pemilik), user_id/parent tidak fillable dan ditolak dari request, CSRF 419, escaping XSS pada form/detail/grafik, FK/cascade dalam SQLite memori, dan simulator read-only. Integrasi baru juga memastikan data pengguna lain tidak ikut dihitung maupun berubah.

Tidak ada indikasi kebocoran data pada skenario yang diuji. Ini bukan pengganti penetration test atau audit seluruh dependency.

## Performa

Dengan 30 semester pada halaman overview kedua, hanya **dua query yang mengandung agregat academic_courses**: riwayat progres keseluruhan dan data kartu halaman aktif. Tidak ada query per kartu, tidak ada SQL mutasi. Service progres sendiri tetap satu query aggregate berdasarkan test existing dengan 25 semester. Mata kuliah tidak dimuat sebagai koleksi untuk menghitung GPA/progres. Semua data progres memang membutuhkan agregat seluruh semester, sehingga ukuran payload/render grafik bertambah sesuai jumlah semester; tidak dilakukan benchmark beban produksi.

## Aksesibilitas

Audit DOM otomatis pada overview, tambah/edit semester, detail semester, tambah/edit mata kuliah, dan simulator memeriksa ID unik, target aria-labelledby/aria-describedby yang tersedia, dan label kontrol. Grafik memiliki marker fokus, label lengkap, panah kiri/kanan, Escape, legenda dengan bentuk/garis selain warna, dan tabel ber-caption/header scope. Simulator memiliki status aria-live, error alert, debounce/cancellation/race guards yang tercakup tes JavaScript.

Tes kontras memperluas pasangan token forest/surface, forest/forest-surface, accent-ink/gold-surface, accent-ink/surface, serta accent-hover/surface pada light dan dark; seluruh pasangan teks yang diuji mencapai minimal 4.5:1. Token readable/surface untuk border juga melewati ambang non-text 3:1. Kontras ini merupakan pemeriksaan token sumber, bukan hasil pengukuran piksel/computed style di browser. Reduced-motion dan native keyboard input dipertahankan; pembaca layar nyata belum diuji. Tidak mengklaim konformansi WCAG penuh.

## Responsive dan batas verifikasi

Browser inventory mengembalikan `browsers: []` dan `The browser access host is unavailable`. Karena itu pengujian visual/interaksi pada **375px, 768px, 1440px belum dilakukan**. Tidak ada screenshot atau klaim lolos visual.

Review CSS statis menemukan grid akademik/form satu kolom pada <=640px, kartu dua kolom sampai 1100px, dan tiga kolom di desktop; simulator satu kolom sampai 1000px. Chart/tabel memakai scroll lokal, min-width:0 pada wrapper utama, dan max-width:100% agar tidak memaksa lebar halaman. Dark mode memakai token workspace dan reduced-motion tidak memperkenalkan animasi baru. Elemen terpotong, overflow riil, zoom, fokus/pointer/touch, dark mode riil, serta rendering font tetap harus diperiksa manual di ketiga ukuran.

Daftar manual setelah browser tersedia: jalankan alur CRUD dan simulator dengan jaringan lambat/offline; gunakan Tab/Shift+Tab/panah/Escape; arahkan pointer dari titik grafik ke detail lalu keluar section; uji light/dark dan refresh; gunakan nama/kode panjang dan input invalid; periksa overflow halaman terpisah dari scroll lokal grafik/tabel, zoom 200%, dan pembaca layar.
