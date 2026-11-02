# Tahap 8.2.3 — Edit Tugas Livewire

## Audit dan batas perubahan

Checkout pada audit memiliki TaskFilters Livewire dan Kanban Alpine, tetapi halaman Tambah Tugas masih berupa Blade/native POST; tidak ditemukan komponen Livewire tambah tugas. Tahap ini tidak memigrasikan Tambah Tugas, hapus, drag-and-drop, maupun fitur lain.

GET tasks.edit tetap melalui TaskController@edit dan policy existing. Halaman Blade hanya memasang komponen EditTask dalam editor.layout yang opt-in Livewire. Route PUT/PATCH tasks.update, controller update, model, policy, schema, scheduler, dan kontrak API status tidak diubah. Form tetap memiliki method POST + CSRF + PUT override dan action existing, sehingga fallback tanpa JavaScript tetap tersedia.

## Reuse dan validasi

EditTask memakai `UpdateTaskRequest::rules()` dan `messages()` melalui instansiasi langsung (bukan resolve FormRequest dari container yang akan menjalankan lifecycle HTTP). Tidak ada mapping/rules bisnis baru. Karena Livewire melewati TrimStrings/ConvertEmptyStringsToNull, save menormalisasi string dan string kosong seperti middleware native sebelum validasi. Array/nilai malformed tetap ditolak aturan existing, bukan dikonversi ke teks.

Partial tasks/_form, editor.field, editor.errors, dan editor.actions dipakai bersama. Binding wire:model dan loading hanya ditambahkan ketika livewireEdit true. Mode default tetap form native yang sama pada Tambah Tugas. Field helper memiliki opsi oldInput default true; EditTask memakai state komponen setelah mount agar old session input tidak menimpa input baru setelah validasi gagal. Old input dan errors dari fallback PUT dimuat saat mount.

## Security dan penyimpanan

Task ID adalah Locked property. Auth diperiksa pada boot; policy update diperiksa pada mount, hydration, render, sebelum validasi save, dan kembali pada record fresh dalam transaction sebelum update. Ownership tidak pernah diambil dari client. Public properties hanya field form yang didukung; update memakai hasil validated whitelist. Tugas yang dihapus atau berpindah pemilik saat editor terbuka tidak dibuat ulang/ditimpa. Database transaction melakukan update atomik pada record yang sudah diotorisasi.

Livewire memakai session/web/CSRF bawaan seperti integrasi sebelumnya. Layout memuat satu entry Livewire+Alpine, tidak app.js bersamaan. Tidak ada script/alur Livewire baru untuk Kanban dan tidak ada wire:navigate.

## UX dan sinkronisasi

Form mempertahankan Editorial Luxury, label, error summary, aria-describedby, dark mode dan layout responsif. Fieldset/button dinonaktifkan selama save; label/loading live menunjukkan penyimpanan. Error validasi mempertahankan state pengguna dan tidak menyimpan perubahan. Pesan offline menjelaskan bahwa perubahan belum dikonfirmasi.

Sukses memberi flash `Tugas berhasil diperbarui.` dan redirect normal ke tasks.show, sama seperti controller lama. Kembali ke tasks.index menyiapkan snapshot card dan query TaskFilters baru; tidak ada board aktif pada halaman edit yang perlu dimorph atau dikirim event. Notifikasi deadline tetap melalui fallback workspace/scheduler existing, bukan implementasi sinkronisasi kedua.

## Cara mencoba

Login → /tasks → Edit tugas milikmu. Ubah judul/deskripsi/deadline/prioritas/status, klik Update Tugas. Periksa detail dan kembali ke daftar untuk melihat nilai terbaru. Coba validasi kosong/invalid, optional field kosong, serta akses ID pengguna lain. Tanpa JavaScript, form tetap dapat dikirim melalui route PUT.

Tests memakai SQLite memori; mencakup initial values, shared native fallback, bundle isolation, success/redirect, validasi/messages, nullable conversion, preservation on errors/XSS escaping, locked ID, guest, pergantian session/pemilik, task dihapus saat edit, query daftar setelah update, serta notifikasi workspace. CSRF dan behavior PUT existing tetap tercakup suite sebelumnya. Tidak ada migration, dependency, atau data development yang dihapus.

Interaksi browser nyata, request error UI, focus setelah respons, loading, responsive/dark-mode visual dan integrasi password/browser extension tidak dianggap terverifikasi hanya dari tests HTTP/komponen. Perlu uji manual saat browser automation tersedia.

## Catatan setelah Tahap 8.2.4

Temuan Tambah Tugas masih Blade di atas merupakan kondisi pada audit tahap 8.2.3. Tahap 8.2.4 kini memasang CreateTask; sumber aturan/pesan tetap StoreTaskRequest. Lihat `livewire-create-task.md`. EditTask dan perilaku update tidak dimigrasikan ulang.
