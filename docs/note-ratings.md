# Rating catatan publik

Migration `2026_10_30_125432_create_note_ratings_table.php` telah diterapkan pada tahap sebelumnya. Implementasi UI tidak menjalankan migration atau mengubah skema. Library dan detail catatan publik menggunakan agregat database asli.

## Endpoint

Seluruh route menggunakan auth, CSRF, dan nested scoped bindings. Kirim `Accept: application/json` dan rating sebagai integer JSON, misalnya `{"rating":4}`. Laravel 13 `integer:strict` menolak boolean, desimal, dan string numerik.

- `POST /notes/{note}/ratings`: buat rating; HTTP 201.
- `PUT` atau `PATCH /notes/{note}/ratings/{rating}`: perbarui rating sendiri; HTTP 200.
- `DELETE /notes/{note}/ratings/{rating}`: hapus rating sendiri; HTTP 200.

`user_id` dan `note_id` dalam body ditolak. Keduanya ditentukan oleh session dan URL. Satu pengguna mempunyai maksimal satu rating per catatan; POST kedua menghasilkan validasi 422, bukan menimpa rating. Unique constraint database juga melindungi request bersamaan.

Create/update hanya diizinkan untuk catatan public yang bukan milik pengguna. Pengguna tidak dapat mengubah atau menghapus rating orang lain. Pengguna tetap boleh menarik rating miliknya jika catatan kemudian menjadi private; respons penghapusan tersebut memiliki `data.statistics: null` dan tidak membocorkan isi atau statistik catatan private. Rating lama tidak dihapus otomatis saat visibility berubah.

## Statistik Library dan detail

Contoh query untuk koleksi publik, setelah migration diterapkan:

```php
$notes = Note::query()
    ->publicNotes()
    ->where('user_id', '!=', $user->id)
    ->withRatingStatisticsFor($user->id)
    ->latest()
    ->paginate(20);
```

Setiap model menyediakan `average_rating`, `total_ratings`, dan `current_user_rating`. Aggregate dan subquery dikerjakan dalam satu SELECT, sehingga pembacaan atribut tersebut tidak menambah query per kartu. Gunakan scope kepemilikan/akses yang sama dengan Library; pada halaman detail, jalankan `Gate::authorize('view', $note)` sebelum mengambil statistik.

Catatan tanpa rating mempunyai average `null`, total `0`, dan rating pengguna `null`. Respons mutation menyediakan `data.statistics` dari data sesungguhnya. Foreign key cascade menghapus rating jika note atau pengguna terkait dihapus.

## Interaksi bintang

Pada detail catatan publik milik pengguna lain, pilih 1–5 bintang lalu tekan Simpan rating. Radio native mendukung keyboard (Tab dan tombol panah); label bernomor menyediakan target sentuh minimal 44px. Hover/fokus hanya memberikan pratinjau. Nilai tersimpan dan statistik berubah setelah respons server tervalidasi. Pembaruan menggunakan PATCH; penghapusan menggunakan DELETE setelah konfirmasi. Loading mengunci pengiriman ganda. Kegagalan memulihkan nilai tersimpan dan menampilkan pesan live; bila koneksi putus atau timeout, muat ulang untuk memeriksa apakah server telah memproses request.

Pemilik hanya melihat statistik. Catatan private tidak menampilkan panel atau statistik kartu. Semua statistik daftar diambil melalui `withRatingStatisticsFor()` tanpa query per kartu. Tidak ada HTML mentah dari konten pengguna pada komponen ini.

Untuk pemeriksaan manual, gunakan dua akun: buat catatan public pada akun pertama, lalu buka detailnya dengan akun kedua. Simpan, ubah, dan hapus rating; refresh untuk memeriksa persistensi. Periksa keyboard, tampilan mobile, dan dark mode. Matikan koneksi melalui DevTools untuk memeriksa pesan gagal dan rollback.

## Sorting dan filter Library

Form GET `/notes` menerima `sort` dari allowlist: `newest` (default), `oldest`, `highest_rating`, `lowest_rating`, atau `most_rated`. Waktu pembuatan digunakan untuk terbaru/terlama. Semua urutan memiliki ID sebagai pemecah seri; catatan tanpa rating berada terakhir dalam urutan rata-rata tertinggi/terendah.

`min_rating` dapat kosong, `3`, `4`, atau `5`. Filter memakai AVG asli (tanpa pembulatan), mengecualikan catatan tanpa rating, dan dijalankan setelah scope akses. Subquery berkorelasi kompatibel SQLite digunakan pada query hasil dan hitungan pagination. Search, mata kuliah, visibility pada tab milik sendiri, urutan, serta minimal rating tersimpan pada URL dan pagination. Reset menghapus filter dan mengembalikan urutan Terbaru sambil mempertahankan tab. Tidak ada sorting koleksi PHP atau query rating per kartu.
