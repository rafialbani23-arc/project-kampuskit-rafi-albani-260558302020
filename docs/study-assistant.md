# Asisten Belajar KampusKit

Fitur ada di **Catatan → buka catatan → Asisten belajar**: ringkasan, penjelasan sederhana, dan lima soal latihan dengan jawaban yang bisa dibuka satu per satu. Hasil sementara tidak mengubah atau disimpan ke catatan asli.

## Aktivasi oleh pengelola

Saat ini fitur belum terhubung karena API key belum tersedia. Buat API key di akun OpenAI dengan akses API dan model yang aktif, lalu isi `.env` lokal/server (jangan kirim key ke chat atau commit ke Git):

```dotenv
STUDY_AI_ENABLED=true
OPENAI_API_KEY=isi_key_di_server
STUDY_AI_MODEL=gpt-6.1-terra
```

Jalankan `php artisan config:clear` setelah mengubah konfigurasi lokal. Saat deployment menggunakan cache konfigurasi, bangun kembali dengan `php artisan config:cache`. Untuk menonaktifkan, ubah `STUDY_AI_ENABLED=false` dan perbarui cache konfigurasi.

Model dapat diganti dengan model Responses API yang mendukung Structured Outputs dan `reasoning.effort=low`. Penggunaan API dapat berbayar; atur anggaran pemakaian pada akun penyedia. Panduan resmi: [API quickstart](https://developers.openai.com/api/docs/quickstart), [Structured Outputs](https://developers.openai.com/api/docs/guides/structured-outputs), [model default](https://developers.openai.com/api/docs/models/gpt-6.1-terra).

## Perilaku dan batas

- Tidak ada pengiriman otomatis saat membuka halaman. Pengguna memilih jenis bantuan, menyetujui pengiriman, lalu menekan **Buat dengan AI**.
- Hanya judul, mata kuliah, dan isi catatan yang dikirim. Tidak ada email, identitas akun, riwayat percakapan, atau catatan lain dalam payload.
- Catatan pribadi hanya dapat diproses pemilik. Catatan publik dapat diproses pembaca yang login. Admin tidak dapat mengakses catatan pribadi pengguna lain. Catatan yang disembunyikan tidak dapat diproses.
- `store:false` dikirim ke Responses API. Ini bukan jaminan penghapusan seluruh log penyedia; kebijakan retensi penyedia tetap berlaku. Aplikasi tidak menyimpan hasil ke database atau mencatat isi/key dalam log khusus AI.
- Batas 20.000 karakter per catatan, 10 percobaan per pengguna per jam, satu permintaan aktif per pengguna, timeout 60 detik, tanpa retry otomatis. Percobaan yang gagal dapat ikut dihitung untuk mencegah penyalahgunaan.
- Lock dan kuota memakai cache aplikasi. Gunakan cache persisten bersama, seperti database atau Redis, untuk deployment banyak worker/server. Jangan gunakan cache array pada produksi.
- Output divalidasi dan ditampilkan sebagai teks yang di-escape, bukan HTML. Jawaban tetap dapat keliru dan perlu dicocokkan dengan sumber.
- Hasil tidak tersimpan setelah reload. Koneksi langsung belum diuji tanpa API key; pengujian otomatis menggunakan HTTP fake dan tidak mengirim catatan ke penyedia.

## Cek setelah aktivasi

1. Buka catatan uji yang tidak berisi data sensitif.
2. Pilih ringkasan, centang persetujuan, dan buat hasil.
3. Ulangi untuk penjelasan dan latihan; pastikan lima jawaban dapat dibuka.
4. Bila gagal, periksa koneksi server, key, akses model, dan batas pemakaian akun. Jangan menampilkan key atau respons error mentah kepada pengguna.

## Validasi implementasi (8 Desember 2026)

- 28 pengujian khusus AI lolos: ketiga mode, persetujuan, akses catatan pribadi/publik/moderasi, perubahan akses saat proses, properti terkunci, format jawaban, escaping, timeout/kegagalan koneksi, kuota, dan lock.
- Seluruh 896 pengujian Laravel (6.096 assertions), 124 pengujian JavaScript, dan build Vite berhasil.
- Panel diperiksa di browser pada desktop dan lebar ponsel 375 px, tema terang/gelap, tanpa overflow horizontal dan tanpa error konsol. Tombol nonaktif saat koneksi belum dikonfigurasi.
- Hasil AI langsung belum diverifikasi: API key belum tersedia. HTTP fake hanya dipakai dalam pengujian otomatis, tidak dalam aplikasi pengguna.

## Gemini (opsi kuota gratis)

Penyedia aktif kini Gemini. Isi konfigurasi server berikut, tanpa mengirim key ke chat:

```dotenv
STUDY_AI_ENABLED=true
STUDY_AI_PROVIDER=gemini
GEMINI_API_KEY=isi_key_dari_google_ai_studio
GEMINI_MODEL=gemini-4-hydrogen
```

Jalankan `php artisan config:clear` setelah menyimpan. Untuk kembali ke OpenAI gunakan `STUDY_AI_PROVIDER=openai`; key kedua penyedia terpisah dan tidak saling digunakan. Tidak ada fallback otomatis yang dapat memakai saldo OpenAI.

Gemini memakai Interactions API, `store:false`, tanpa tools, dengan batas input/output dan validasi yang sama. Consent menampilkan nama penyedia aktif. Free Tier memiliki batas penggunaan dan materi dapat digunakan Google untuk meningkatkan produknya; hindari informasi sensitif. Kuota gratis bergantung akun/project dan tidak dijamin tanpa batas. Lihat [harga resmi](https://aistudio.google.com/docs/pricing) dan [Structured Outputs](https://aistudio.google.com/docs/structured-output).

Koneksi langsung Gemini belum diuji karena GEMINI_API_KEY belum terisi.

## Groq Cloud

Penyedia aktif: Groq. Konfigurasi server:

```dotenv
STUDY_AI_ENABLED=true
STUDY_AI_PROVIDER=groq
GROQ_API_KEY=isi_key_asli
GROQ_MODEL=openai/gpt-oss-20b
```

Jalankan `php artisan config:clear`, buka detail catatan, setujui pengiriman ke Groq Cloud, lalu tekan Buat dengan AI. Model default mendukung Structured Outputs strict melalui Chat Completions. Key tetap di server; tidak ada fallback otomatis ke penyedia lain. Kebijakan penyimpanan/pemrosesan mengikuti Groq, bukan pengaturan `store:false` pada penyedia lain. Kuota tergantung project Groq. [Dokumentasi](https://console.groq.com/docs/structured-outputs).
