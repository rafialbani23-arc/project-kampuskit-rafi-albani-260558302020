# Academic Records

Data akademik pribadi dengan CRUD, dashboard akademik, serta IP semester dan IPK kumulatif otomatis. Target Grade Simulator tersedia melalui endpoint JSON dan halaman interaktif `/academic/simulator`. Lihat `academic-target-simulator.md`.

## Database

- `academic_semesters`: id, user_id (FK users, cascade delete), name, academic_year (9 karakter), semester_number (unsigned integer), timestamps. Index gabungan `(user_id, semester_number)` mendukung daftar semester pengguna. Nomor semester divalidasi 1–14.
- `academic_courses`: id, academic_semester_id (FK academic_semesters, cascade delete), course_name, course_code nullable, credits (unsigned integer), grade nullable (2 karakter), timestamps. SKS divalidasi 1–6; grade mengikuti enum. Foreign key SQLite wajib aktif (`DB_FOREIGN_KEYS=true`, default konfigurasi project).
- Tidak ada unique constraint nama/kode mata kuliah: pengulangan pada semester lain diperbolehkan.
- Kedua migration telah diterapkan pada tahap sebelumnya dengan persetujuan pengguna; tahap UI tidak menjalankan migration. Pengujian memakai SQLite `:memory:`; jangan menerapkan migration development tanpa persetujuan.

## Relasi dan keamanan

User `academicSemesters()` → AcademicSemester `user()` dan `courses()` → AcademicCourse `academicSemester()`. Parent/pemilik tidak fillable; controller membuat record lewat relasi milik pengguna atau semester yang sudah diotorisasi. Input user_id dan academic_semester_id ditolak. Policy mengembalikan 404 untuk akses data orang lain. Scoped bindings memastikan course benar-benar berada pada semester di URL, termasuk jika kedua semester milik pengguna yang sama.

Semua route berada di middleware auth dan web (CSRF). Form menampilkan teks dengan escaping Blade; seluruh input memakai Form Request dengan pesan Indonesia. Format tahun YYYY/YYYY harus berurutan, misalnya 2026/2027. Batas numerik dan format merupakan validasi aplikasi; foreign key dan cascade ditegakkan database.

## Skala default

`App\Enums\AcademicGrade` adalah satu sumber skala default KampusKit, bukan standar universal kampus. `points()` mengembalikan integer berskala `SCALE=100`: A=400, AB=350, B=300, BC=250, C=200, D=100, E=0. `AcademicCourse::gradePoints()` mengembalikan null untuk nilai yang belum tersedia, membedakannya dari E=0. Service kalkulator memakai bobot integer ini sampai langkah akhir, tanpa floating point.

## Route dan uji manual

Setelah kedua migration diterapkan dengan izin pengguna, login lalu buka `/academic/semesters`. Tambah semester, buka detail, tambah mata kuliah (grade boleh kosong), edit, dan hapus. Penghapusan semester juga menghapus mata kuliah terkait; form memberi konfirmasi. Routes menggunakan nama `academic.semesters.*` dan `academic.semesters.courses.*`, mendukung seluruh aksi resource. Index course mengarahkan ke detail semester tempat daftar mata kuliah tersedia. Menu Akademik & IPK pada sidebar mengarah ke overview akademik.

Pengujian otomatis mencakup CRUD, guest, policy, scoped binding, input invalid, anti pemalsuan kepemilikan, enum, FK, cascade, CSRF, XSS, serta isolasi data pengguna. Tampilan browser dan penggunaan interaktif pada perangkat nyata perlu diverifikasi secara manual.

## Academic Dashboard UI (Tahap 6.3)

Overview `/academic/semesters` menampilkan total semester, mata kuliah, dan SKS seluruh data pengguna login, independen dari pagination. Total SKS mencakup seluruh mata kuliah tercatat, termasuk yang belum dinilai, bukan SKS lulus. Agregat database digunakan untuk overview dan kartu semester agar tidak ada query per kartu.

Kartu semester menampilkan tahun akademik, jumlah mata kuliah, total SKS, serta tautan detail/edit. Detail semester berisi daftar mata kuliah yang dipaginasi, badge nilai (termasuk belum dinilai), dan aksi CRUD. Form mempertahankan CSRF, method spoofing, old input, validasi backend, serta policy/scoped bindings. Komponen memakai token Editorial Luxury, grid mobile satu kolom, dark mode workspace, dan reduced motion yang sudah tersedia. Tidak ada kalkulator IPK atau migration baru pada tahap UI.

## Kalkulator IP dan IPK otomatis

`AcademicGpaCalculator` adalah sumber tunggal agregasi dan perhitungan. SQL menjumlahkan SKS dinilai (grade tidak null), SKS belum dinilai, dan mutu tertimbang berskala 100 (`SUM(SKS × AcademicGrade::points())`). CASE SQL dibentuk langsung dari enum, tanpa mapping kedua. IP semester dan IPK menggunakan total mutu berskala dibagi SKS dinilai. E memiliki bobot nol tetapi SKS-nya tetap masuk denominator. Null tidak masuk denominator. Bila belum ada SKS dinilai, GPA null dan UI menampilkan **Belum tersedia**, bukan 0.00.

Tidak ada pembulatan semester sebagai input IPK. Pembagian integer dengan quotient/remainder menerapkan round-half-up hanya pada hasil akhir dua desimal; mutu tertimbang juga diformat dari integer berskala. Hasil GPA berupa string dua desimal atau null. Angka tidak disimpan pada tabel maupun cache, sehingga create/update/delete langsung tercermin pada kunjungan halaman berikutnya.

Contoh manual: semester 1 A (3 SKS) + B (1 SKS) → mutu 15, SKS dinilai 4, IP **3.75**. Semester 2 C (6 SKS) + E (2 SKS) → mutu 12, SKS dinilai 8, IP **1.50**. IPK **(15 + 12) / (4 + 8) = 2.25**, bukan rata-rata kedua IP. Mata kuliah grade null tidak mengubah hasil tersebut.

Kebijakan pengulangan versi awal: **setiap entri yang dinilai dihitung**, termasuk nama/kode mata kuliah sama yang diulang di semester berbeda. Tidak ada pemilihan nilai terbaik atau penggantian nilai lama. Ini skala dan kebijakan default KampusKit, bukan aturan universal kampus.

Overview dan kartu semester memakai query aggregate, tanpa memuat koleksi mata kuliah atau query per kartu. Agregat kartu dibatasi pada scope semester yang diminta; overview kumulatif hanya memakai relasi pengguna login. Jumlah query tetap walaupun jumlah semester bertambah. Detail semester diotorisasi sebelum membaca agregat dan tetap memakai pagination daftar mata kuliah.

Cara mencoba: login → Akademik & IPK → tambah semester/mata kuliah dan nilai. Overview menampilkan IPK dan SKS dinilai/belum dinilai; kartu menampilkan IP semester; detail menampilkan Ringkasan Nilai dan mutu tertimbang. Ubah grade/SKS atau hapus entri milikmu, kemudian buka kembali overview/detail untuk memeriksa hasil terbaru. Pengujian otomatis memakai SQLite memori dan tidak mengubah data development. Tidak ada migration baru.

## Grafik Perkembangan Akademik (Tahap 6.6)

Academic Overview menampilkan dua seri SVG: IP semester (burgundy, penuh/lingkaran) dan IPK kumulatif (forest, putus-putus/kotak). `AcademicProgressService` membaca agregat semester milik pengguna melalui `AcademicGpaCalculator::withSemesterStatistics()` dalam satu query; seluruh model mata kuliah tidak dimuat. Overview memakai summary dari data progres yang sama sehingga tidak melakukan query kumulatif tambahan. Query per kartu tetap tidak ada.

Urutan akademik adalah `academic_year ASC`, `semester_number ASC`, kemudian ID sebagai pemecah seri bila dua semester memiliki tahun/nomor identik. Format tahun YYYY/YYYY yang sudah divalidasi dapat diurutkan secara leksikografis. Urutan ini berlaku untuk grafik, tabel, dan kartu overview; waktu pembuatan bukan urutan akademik.

Setiap titik menjumlahkan **mutu integer berskala dan SKS dinilai asli** sampai semester tersebut, lalu memanggil `AcademicGpaCalculator::summarize()` untuk menghitung IPK. IP semester memakai agregat semester itu sendiri. Tidak ada rata-rata IP semester atau pembulatan perantara sebagai input titik berikutnya. Grade E adalah nilai dengan bobot nol, bukan nilai kosong. Semester tanpa nilai mempunyai IP null; IPK juga null sampai ada nilai sebelumnya, lalu tetap melanjutkan IPK sebelumnya selama tidak ada SKS dinilai baru.

Data grafik dan tabel identik. Grafik IP terputus pada null, tidak menggambarnya sebagai 0.00. Tanpa nilai sama sekali, section menampilkan empty state dan tabel semester (jika ada), bukan data dummy. Satu semester bernilai memiliki titik asli dan pesan tren belum cukup. Ringkasan tren membandingkan dua semester terakhir yang memiliki nilai dengan rasio mutu/SKS eksak, melewati semester tanpa nilai. Selisih baru diformat dua desimal memakai calculator; kenaikan kecil dapat tampil +0.00 namun arah tren tetap berdasarkan nilai asli. Teks tren selalu menyebut **IP semester**, bukan IPK.

`AcademicProgressChart` hanya memproyeksikan angka tampilan ke koordinat SVG (sumbu 0–4) dan memutus path pada null; tidak menghitung nilai akademik. SVG disajikan server-side dan tabel tersedia tanpa JavaScript. Alpine hanya mengatur detail hover/fokus dan navigasi. Tab fokus pada semester, panah kiri/kanan berpindah titik, Escape menutup detail. Tabel menggunakan caption dan header scope, dengan scroll lokal yang dapat difokuskan pada layar kecil. Chart juga memakai scroll lokal agar teks tetap terbaca tanpa overflow halaman. Tidak ada animasi grafik; tema mengikuti token workspace.

Cara mencoba: buka Akademik & IPK, lihat Perkembangan Akademik. Tambah semester dengan tahun/nomor berbeda dan nilai nyata milikmu; data diurutkan akademis walaupun dibuat terbalik. Arahkan kursor atau fokus Tab pada kolom semester untuk detail; gunakan panah dan Escape. Tabel di bawah grafik menampilkan angka yang sama dan dapat dibuka/ditutup. Data terbaru muncul setelah halaman dimuat kembali. Tidak ada migration, dependency baru, perubahan backend simulator, ataupun penyimpanan hasil progres.
