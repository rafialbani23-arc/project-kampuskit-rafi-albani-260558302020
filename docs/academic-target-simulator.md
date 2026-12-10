# Backend Target Grade Simulator

Simulator read-only memakai `AcademicGpaCalculator` untuk membaca jumlah SKS dinilai dan total mutu **asli** berskala 100. Mapping nilai hanya berasal dari `AcademicGrade`; hasil IPK dua desimal tidak digunakan untuk merekonstruksi total mutu. Tidak ada penyimpanan hasil, cache GPA, migration baru, dependency, atau perubahan data akademik. UI interaktif tersedia pada `/academic/simulator`.

## Endpoint

Keduanya POST dalam middleware web + auth (CSRF). Kirim cookie session pengguna, `Accept: application/json`, `Content-Type: application/json`, serta `X-CSRF-TOKEN` yang valid.

- `POST /academic/simulations/cumulative` (`academic.simulations.cumulative`): `{"target_gpa":"3.50","planned_credits":12}`.
- `POST /academic/semesters/{semester}/simulate-target` (`academic.semesters.simulate-target`): `{"target_gpa":"3.50"}`. Parent harus milik pengguna login; policy mengembalikan 404 sebelum validasi untuk semester orang lain. SKS rencana diambil dari mata kuliah grade null, bukan request. Service semester juga mengotorisasi pemilik.

Target berupa angka/desimal biasa dengan titik, 0–4, maksimal **enam angka desimal**. String desimal dianjurkan untuk menjaga representasi input; notasi eksponen dan koma tidak diterima. Rencana SKS kumulatif integer 1–24. Mode semester memakai seluruh SKS belum dinilai dan tidak dibatasi 24. Semester tidak dipilih melalui body. `user_id`, ID semester, current_gpa, current_credits, dan field total mutu yang terdaftar ditolak; field tambahan tidak pernah dijadikan sumber perhitungan. Validasi gagal memberi HTTP 422 dengan pesan Indonesia; guest JSON 401; CSRF gagal 419.

## Rumus dan presisi

Misalkan C = SKS dinilai, P = SKS berikutnya, W = total mutu berskala 100, T = target dalam integer berskala 1.000.000, dan F = 1.000.000 / AcademicGrade::SCALE.

Kebutuhan rata-rata **eksak** = `(T × (C + P) − W × F) / (P × 1.000.000)`.

Tidak ada floating point pada kalkulasi atau perbandingan. Target maksimal enam desimal disimpan hanya sebagai integer lokal. `required_average_exact` mengembalikan numerator/denominator tanpa pembulatan. Tampilan `required_average`, `target_gpa`, `minimum_possible`, dan `maximum_possible` dibulatkan half-up dua desimal, dalam **string**. `current_gpa` mengikuti hasil calculator, string dua desimal atau null.

- `achievable`: kebutuhan eksak > 0 dan <= 4.
- `already_secured`: kebutuhan eksak <= 0, termasuk nol. Target minimal terpenuhi bahkan bila seluruh SKS berikutnya E.
- `impossible`: kebutuhan eksak > 4, termasuk jika tampilannya membulat menjadi 4.00.

`effective_minimum_average` membatasi kebutuhan ke rentang 0–4 dan **membulatkannya ke atas** dua desimal agar tampilan minimum tidak meremehkan kebutuhan. Misalnya kebutuhan 3.333333 tampil sebagai required_average 3.33 dan effective minimum 3.34. Pada target impossible, nilai efektif yang dibatasi 4.00 **tidak cukup**; `effective_minimum_is_sufficient=false` dan message/status menjelaskan hal itu. Jangan memakai angka tampilan untuk mengganti status eksak.

`minimum_possible` dan `maximum_possible` adalah batas IP/IPK **akhir**, bukan batas rata-rata tambahan: `(mutu sekarang + bobot minimum/maksimum × P) / (C + P)`. Batas bobot berasal dari enum. `target_met_now` membandingkan IP/IPK saat ini secara eksak; null jika belum ada SKS dinilai.

## Semester dan kondisi kosong

Mode semester menggunakan SKS dinilai sebagai C dan SKS grade null sebagai P; grade E tetap masuk C. Tanpa nilai tetapi ada mata kuliah, simulasi tetap berjalan dari nol. Tanpa mata kuliah: `status=empty`, required/effective minimum null dan batas akhir null. Seluruh mata kuliah sudah dinilai: `status=no_remaining_credits`, required/effective minimum null; batas min/max sama dengan IP saat ini dan `target_met_now` menunjukkan hasil perbandingan target. Pada kedua status tanpa rencana tersebut, `mathematically_possible=null` karena tidak ada nilai masa depan untuk direncanakan.

Mode kumulatif tanpa data tetap dapat merencanakan P SKS; current_gpa null, C=0, dan kebutuhan sama dengan target. Mata kuliah existing yang belum dinilai tidak otomatis ditambahkan ke P kumulatif: pengguna menentukan P secara eksplisit. Setiap entri bernilai, termasuk pengulangan di semester lain, dihitung mengikuti calculator.

## Respons

Sukses HTTP 200, envelope `data` dengan mode, semester_id (null pada kumulatif), current_gpa, target_gpa, target_exact, current_credits, current_weighted_points_scaled, planned_credits, required_average, required_average_exact, effective_minimum_average, effective_minimum_is_sufficient, minimum_possible, maximum_possible, target_met_now, mathematically_possible, status, message, recommendations.

Rekomendasi menyediakan skala enum dan penjelasan rata-rata tertimbang. Tidak ada klaim satu huruf pasti cukup bagi semua mata kuliah atau kombinasi nilai tertentu. `mathematically_possible` menunjukkan target minimal tidak melebihi batas semua nilai maksimum; bukan jaminan hasil atau jaminan suatu rata-rata eksak bisa dibentuk dengan distribusi SKS/grade diskret tertentu. Skala/kebijakan KampusKit dapat berbeda dari kampus.

## Contoh manual

C=3, mutu asli=10 (A 2 SKS + C 1 SKS), IPK tampilan=3.33. Target 3.50 dengan P=1 membutuhkan `(3.50 × 4 − 10)/1 = 4.00`, achievable. Menggunakan IPK tampilan × SKS akan keliru memberi 4.01.

C=3, mutu=9 (B 3 SKS), P=3: target 4.00 membutuhkan 5.00 (impossible); target 1.00 membutuhkan −1.00 (already_secured, efektif 0.00); target 3.50 membutuhkan 4.00 (achievable).

## Pengujian

Feature tests menggunakan SQLite memori, mencakup rumus, semua status, presisi, target/SKS batas, kondisi semester, grade E/null, ownership, guest, CSRF, validasi, bentuk JSON, skala enum, jumlah query tetap, serta snapshot record dan pemeriksaan tidak ada SQL mutasi. Database development tidak dipakai untuk menulis data uji. Pengujian UI interaktif dijelaskan pada bagian berikut.

## Interactive UI

GET `/academic/simulator` dilindungi auth dan memakai layout akademik. Ringkasan awal berasal dari calculator. Data pilihan semester dan ringkasan per semester diambil melalui query aggregate dalam scope pengguna, tanpa query per semester. Query opsional `?semester=ID` dapat membuka semester yang dipilih dari halaman detail; ID di luar kepemilikan memberi 404. Shortcut tersedia di Academic Overview dan detail semester.

Dua komponen Alpine independen meminta endpoint POST yang sudah ada. UI menerima target dua desimal (slider/numeric 0–4, step 0.01); endpoint tetap mendukung hingga enam desimal. Nilai target 3.50 dan rencana 18 SKS adalah **default input simulasi**, bukan data akademik atau hasil dummy. Tidak ada perhitungan GPA di JavaScript. Referensi nilai dibentuk langsung dari enum di Blade.

Setiap input menghapus hasil sebelumnya saat itu juga, membatalkan request aktif, serta menunggu debounce 350ms sebelum mengirim. Nomor versi request diperiksa setelah fetch dan JSON parsing, sehingga respons lama tidak bisa menimpa hasil terbaru sekalipun abort diabaikan. Timeout 15 detik melepas loading. Kesalahan session/authorization/validasi/koneksi ditampilkan dengan teks aman; hasil tidak dipertahankan sebagai hasil input yang baru. Tombol Hitung sekarang menjalankan input valid tanpa menunggu debounce.

Native range dan number mendukung keyboard; label, focus ring workspace, status aria-live, dan panel error tersedia. Bila numeric input tidak valid, slider mempertahankan posisi valid terakhir, hasil disembunyikan, dan input diberi pesan error sampai diperbaiki. Native blur menormalkan angka valid menjadi dua desimal. Semester kosong/tanpa SKS tersisa memakai status dan pesan backend. Minimum efektif yang dibatasi 4 bukan solusi bagi target impossible; UI menjelaskan status berdasarkan presisi asli.

Cara mencoba: login → Akademik & IPK → Simulator Target IPK. Ubah target atau SKS dan tunggu hasil, atau tekan Hitung sekarang. Pilih semester untuk simulasi IP semester. Uji perubahan cepat saat jaringan lambat, offline, keyboard Tab/panah, dark mode, dan mobile. Semua simulasi read-only. Tests mencakup markup halaman, scope/privacy, snapshot baca-saja, input sinkron, debounce, race termasuk JSON lambat, timeout, respons invalid, error HTTP, dan status backend. Verifikasi visual serta interaksi perangkat nyata tetap perlu pemeriksaan browser manual.
