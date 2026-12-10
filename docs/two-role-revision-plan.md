# Revisi dua peran KampusKit

7 Desember 2026. Tahap implementasi: dua peran aktif admin/user, navigasi administrasi terpisah dari workspace pribadi, keamanan akun dengan Fortify TOTP dan layanan email Laravel, koreksi data akademik, laporan konten, moderasi sembunyikan/pulihkan, serta regresi lintas peran.

Data development tidak dimutasi. Migration additive disiapkan dan hanya dijalankan oleh RefreshDatabase pada SQLite memory sampai persetujuan penerapan diberikan. Akun legacy academic_staff tidak dipromosikan otomatis; role tidak dikenal tidak memperoleh kewenangan admin. Admin memilih peran baru secara eksplisit dengan konfirmasi password.

Kriteria: mahasiswa tidak mengubah data resmi; admin tidak mendapat akses otomatis ke catatan private/anggaran; Livewire memeriksa kembali akses pada setiap request; permintaan koreksi tidak mengubah grade; konten moderasi tidak dihapus; tindakan terekam; nilai/IPK tetap memakai service existing. Login tunggal dan seluruh route lama tetap dipertahankan.

Email dipersiapkan melalui provider Laravel; pengiriman eksternal tidak dilakukan saat pengembangan. Wajib menyiapkan mail transport sebelum mengaktifkan kewajiban verifikasi email di production. TOTP menggunakan Laravel Fortify, bukan algoritma buatan aplikasi. Secret dan recovery codes terenkripsi serta tidak dimasukkan HTML kecuali saat setup/recovery dengan password.

Implementasi dan pengujian selesai. Rincian hasil, perubahan keamanan, verifikasi browser, serta dua migration yang masih Pending ada di [laporan akhir](two-role-final-report.md). Penerapan database development memerlukan persetujuan terpisah.
