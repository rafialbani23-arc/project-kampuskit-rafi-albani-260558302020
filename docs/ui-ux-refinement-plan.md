# KampusKit — Modern Editorial Campus SaaS

## Audit sebelum perubahan

Scope seluruh keluarga halaman: welcome; login/register; shell/sidebar/topbar/mobile; dashboard; task Kanban/create/edit/detail; weekly schedule/form/detail; notes library/editor/detail/rating; academic overview/semester/course/forms/GPA/simulator/chart; notifications; delapan campus workspace dan pending state. Controller, route, database, authorization, formula, source JS dan kontrak wire/Alpine tidak menjadi scope perubahan.

Temuan: hero metaforis berulang, banyak eyebrow bahasa Inggris tanpa fungsi navigasi, empty state terlalu motivasional, border/card bersarang, heading serif terlalu merata, field/control/action density berbeda, listing barang tampil seperti daftar administrasi, budget belum terasa ledger, katalog event/peluang hampir sama, serta label fitur belum tersedia pada dashboard yang sudah tidak sesuai ketersediaan route.

## Keputusan desain

Identitas dipertahankan: cream sebagai kertas kerja, burgundy untuk tindakan utama, forest untuk konteks positif/keuangan, gold secukupnya. Serif hanya untuk judul halaman dan bagian editorial; DM Sans untuk data, kontrol, daftar dan kartu. Tidak mengganti font/dependency.

Ritme ruang 4/8/12/16/24/32/48/64; radius kontrol 8–10, panel 12; bayangan hanya floating surface. Fokus konsisten dan reduced motion tetap aktif. Navigasi mobile, breakpoint 1024, refs, inert, event dan hirarki Livewire tidak diubah.

## Tahapan

1. Shell, hierarki typography, shared page heading, kontrol/form/table/dropdown; welcome/auth copy.
2. Dashboard dan teks lintas modul: informasi langsung, tautan ke fitur existing, tanpa mengambil data backend baru.
3. Campus workspaces: budget ledger; peluang editorial rows; event date cards; marketplace gallery; forum thread/list; hotline directory; settings account sections. Reuse field/feedback dan seluruh wire actions.
4. Automated tests, production build, snapshot browser desktop/mobile/light/dark; review overflow, fokus, menu dan state populated/empty. Data development tidak dipakai untuk mutasi.

## Batas

Tidak menyamarkan keterbatasan backend: dashboard jadwal/aktivitas yang belum tersambung tetap dijelaskan sebagai keterbatasan ringkasan. Tidak menambahkan pengambilan data, menyimpan preferensi baru, mengubah conditional authorization atau memindahkan DOM Kanban ke dalam subtree Livewire. Konfirmasi native tetap native; tidak membuat modal pengganti karena akan mengubah interaksi/kontrak.
