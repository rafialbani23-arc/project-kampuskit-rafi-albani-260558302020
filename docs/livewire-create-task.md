# Tahap 8.2.4 — Tambah Tugas Livewire

## Implementasi dan batas perubahan

GET tasks.create tetap melalui TaskController@create, auth, dan Gate create existing. View memasang `<livewire:create-task />` dan mengaktifkan satu bundle Livewire/Alpine melalui editor.layout. TaskController@store dan route POST tasks.store tetap tersedia sebagai fallback native, dengan CSRF dan Form Request existing. Tidak ada perubahan model, policy, database, scheduler, TaskFilters, Kanban, atau drag-and-drop.

`CreateTask` mengecek authentication dan Gate create di boot pada setiap request serta sebelum insert. Aturan/pesan langsung memakai `StoreTaskRequest::rules()` dan `messages()` melalui instansiasi langsung, tanpa menjalankan lifecycle HTTP FormRequest pada request Livewire. Data yang disimpan hanya hasil validate, melalui `auth()->user()->tasks()->create(...)` dalam transaction; user_id tidak pernah diambil dari public state.

Normalisasi memakai Str::trim dan konversi string kosong menjadi null agar sama dengan middleware POST Laravel, yang dilewati Livewire. Mixed property memungkinkan input malformed ditolak validasi existing dengan pesan Indonesia. Defaults diambil dari model Task saat mount: priority medium, status todo; optional description/deadline kosong. Old input dan error session dimuat untuk menjaga fallback POST.

## Reuse UI

Partial tasks/_form memakai flag umum `livewireForm`; alias `livewireEdit` tetap didukung sehingga EditTask tidak perlu berubah. Field/editor/actions, layout, CSS loading, error summary dan aksesibilitas dipakai kembali. Nilai public komponen menjadi sumber setelah mount, bukan old session input. Nama field dan tampilan Editorial Luxury tetap sama. Satu entry Livewire+Alpine dimuat pada create, tanpa app.js bersamaan.

Form tetap method POST, action tasks.store, dan @csrf. wire:submit menyimpan via komponen ketika JavaScript aktif; tanpa JS, native POST berjalan. Fieldset/tombol disabled selama save dengan loading aria-live, pesan offline, dan retry validasi tanpa kehilangan input. Submit sukses memberi flash `Tugas berhasil dibuat.` lalu navigasi normal ke tasks.show seperti controller existing.

## Submit berulang dan batasnya

CreatedTaskId adalah Locked. Setelah satu save sukses, pemanggilan save berikut pada state komponen yang sama mengarah ke task yang sama (dengan Gate view), tanpa insert kedua. Livewire wire:submit/disabled UI mencegah klik berulang saat pending. Ini **bukan** jaminan idempotensi global untuk replay snapshot awal, request konkuren independen, refresh, atau tab/form berbeda. Tidak menambah unique constraint atau deduplikasi berdasarkan judul, karena judul sama dapat sah. Bila respons jaringan hilang, periksa daftar sebelum mengirim ulang; tidak ada auto-retry insert.

## Integrasi

Setelah redirect detail, kembali ke tasks.index memuat TaskResource snapshot dan hasil TaskFilters terbaru. Mekanisme notifikasi tetap fallback workspace/scheduler; tidak ada sinkronisasi kedua dalam CreateTask. Task baru dengan deadline hari ini teruji menghasilkan notifikasi saat workspace dibuka. EditTask dapat membuka hasil create tanpa perubahan. Status PATCH, hapus POST/DELETE, dan drag-and-drop tidak dimigrasikan.

## Pengujian dan manual

Tests menggunakan SQLite memori: route/render/defaults, bundle tunggal, native POST/CSRF markup, owned insert, validated whitelist, aturan/messages invalid, nullable Unicode normalization, validasi/retry/XSS, guest/logout/policy denial, locked identity, unknown ownership property, save berulang pada state sukses, kompatibilitas EditTask/TaskFilters/Kanban, dan notification fallback. Suite existing tetap dijalankan.

Cara mencoba: login → /tasks/create → isi judul dan field lain → Simpan Tugas. Setelah redirect periksa detail, edit, dan kembali ke board. Uji field invalid/kosong, optional fields kosong, keyboard, dark mode, offline serta native POST saat JavaScript dinonaktifkan. Browser/Herd nyata, request jaringan/loading, fokus setelah response, dan layout mobile belum dianggap diverifikasi hanya berdasarkan feature tests.

Tidak ada migration, dependency tambahan, fitur modul lain, atau data development yang dihapus. Pesan pengguna tahap ini terpotong pada audit Task model; implementasi dibatasi pada tujuan migrasi Tambah Tugas yang sudah jelas.
