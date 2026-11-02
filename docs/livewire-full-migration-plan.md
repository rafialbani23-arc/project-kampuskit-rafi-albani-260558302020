# Full Livewire migration — KampusKit

## Audit sebelum implementasi

Baseline 638 Laravel tests, 98 JavaScript tests, build berhasil. PHP 8.4.16 / Laravel 13.39.0 / Livewire 4.4.8. Tidak ada perubahan dependency atau schema yang diperlukan. Pesan pengguna terpotong pada Fase 6; lanjutan diminta secara asynchronous, pekerjaan yang sudah jelas tetap berjalan.

Sudah Livewire: TaskFilters, CreateTask, EditTask; local IntegrationCounter bukan fitur production. Masih HTTP/Blade: delete tugas; CRUD/list jadwal; CRUD/list/filter/sort notes dan rating; CRUD semester/course; academic overview. Alpine: shell/theme/sidebar, Kanban drag/status PATCH, weekly Jakarta clock/filter, note counters, star preview/fetch, target simulator transport, chart tooltip. Authentication tetap native POST; tidak dipaksakan ke Livewire.

Model/policy seluruh resource membatasi owner; Notes view public boleh pengguna login lain tetapi edit/delete hanya owner. Rating harus public/non-owner, unique note+user, integer strict, private withdrawal memiliki response statistics null. Schedule FormRequest after() menjalankan overlap query hari/pengguna sama, update mengecualikan record sendiri. Academic course nested parent harus konsisten. Academic calculator/progress/target services memakai enum dan mutu integer; tidak boleh disalin atau diubah.

Routes/controller/FormRequest native tetap menjadi fallback. Deadline sync middleware hanya pada workspace GET tertentu; scheduler 06:00 Asia/Jakarta dengan withoutOverlapping tidak diubah. SQLite FK/cascade dan existing indexes tidak diubah. Tests memakai :memory:, array session/cache, tidak memakai data development. Vite memiliki standalone Alpine entry dan entry Livewire ESM; satu entry saja per halaman, shared registerAlpine. inject_assets=false. Token CSS dan desain tidak diganti.

## Urutan dan checkpoint

1. Audit + dokumen ini + backup sumber tanpa database/.env.
2. Tugas: delete Livewire terotorisasi, explicit confirm/loading/feedback; board di luar root TaskFilters, status PATCH tetap Alpine. Checkpoint Task/Livewire tests + JS bridge.
3. Jadwal: form Livewire memakai FormRequest termasuk after(), list/search/day serta delete; jam/today widget Alpine tetap. Checkpoint konflik, adjoining, owner, format/time.
4. Notes: form/list/search/filter/sort/pagination/delete/rating Livewire; query privacy/statistik/controller reuse. Checkpoint private/public/owner/rating/escaping/pagination.
5. Academic Records: form/list/delete semester/course, parent scoped dan validasi existing. Checkpoint grade/year/cascade/ownership/GPA.
6. Academic overview: Livewire refresh/data change memakai controller + calculator/progress existing; tooltip/chart Alpine menerima dataset baru. Simulator yang sudah memiliki transport debounce/race aman boleh tetap Alpine; tidak mengganti rumus/endpoint.
7. Seluruh php artisan test, npm run test, npm run build. Dokumentasikan hasil dan keterbatasan browser.

## Boundary dan risiko

Adapter ResourceActions membangun konteks FormRequest (user + bound model/parent), menjalankan authorize/rules/messages/after secara sama, lalu memanggil controller action existing. Ini seam kompatibilitas bertahap, bukan request HTTP internal; tidak menonaktifkan middleware/CSRF dan tidak menyimulasikan login. Transaksi meliputi validasi ulang + write. Resource registry adalah allowlist tertutup; identitas resource/record/parent Locked. Tidak memakai class/URL dari input user. Semua data read di-scope/auth ulang setiap hydration. Semua mutable data hanya validated whitelist.

List akan memakai data/query controller existing, dengan initial data server-only request-local untuk menghindari query awal ganda. Pagination/filters tetap scoped. Initial cache bukan state client; key dipisah per resource/parent/user. Filters menggunakan alias URL datar existing (q, tab, course_name, visibility, sort, min_rating); pagination Livewire tetap mempunyai href HTTP. Form/controller lama dipertahankan, HTTP action/method/CSRF tetap. Validation errors tetap menampilkan input pengguna.

DOM morphing: Kanban di luar root komponen; weekly clock/state adalah Alpine dengan data refresh event, bukan dua pengendali DOM x-for. Graph server SVG + tabel memakai data sama; tooltip state diperbarui/reset setelah refresh. Note counters/preview tidak melakukan perhitungan bisnis. Tidak menambah wire:navigate agar perpindahan bundle aman. Public/private change di tab lain perlu server reauthorization; cached model tidak dipercaya untuk write.

Delete harus confirm pada browser, Gate server, fallback POST/DELETE, loading; pengujian hanya data fixture. Tidak melakukan manual create/delete pada database development. Feedback kegagalan tidak mengklaim mutasi sukses. Submit guard komponen tidak diklaim sebagai idempotensi global lintas replay/tab.

## Rollback

Backup sumber baseline tersedia /tmp/kampuskit-pre-full-livewire.tar (tidak memuat database, .env, vendor, node_modules). Tidak restore database atau menjalankan migrate/fresh. Rollback per modul: kembalikan view wrapper/partial serta komponen/adapter terkait dari backup, pertahankan route/controller native, rebuild Vite, jalankan suite modul dan seluruh tests. File baru yang tidak dipakai tidak perlu dihapus saat rollback. Backup /tmp bersifat sementara; untuk release disarankan commit/version control milik pengguna.

## Kriteria sukses

Seluruh route native/authorization/validation tetap lulus; semua write Livewire punya tests positive/negative, ownership dan parent scoping. Tidak ada private note bocor. Rating tetap integer strict/unique/non-owner. Konflik jadwal sama seperti sebelumnya. IP/IPK/progress/simulator unchanged. Tidak ada N+1 per card. Satu Alpine per halaman. Tidak ada data development diubah atau dependency/schema baru. Visual/keyboard/browser nyata tidak diklaim bila host browser tidak tersedia.

## Checkpoint aktual

- Checkpoint awal form resource: seluruh 638 tes existing lulus sebelum daftar diubah.
- Checkpoint jadwal + integrasi baru: 23 tes / 137 assertions lulus, mencakup konflik, waktu bersebelahan, exclude self, notes privacy/rating, akademik dan cascade.
- Checkpoint diperluas: 24 tes / 183 assertions lulus, termasuk hydration, sesi, input retry, Locked identity, route/form fallback dan query count.
- Checkpoint Notification Center + deadline suite: 34 tes / 239 assertions lulus. Filter, markRead, markAllRead memakai controller existing; scope recipient tetap, task/recipient lain tidak berubah. Badge dan preview topbar menerima konfirmasi read dari server; scheduler/service sync tidak berubah.
- Verifikasi lengkap: **666 tes Laravel / 4196 assertions**, **103 tes JavaScript**, **production Vite build berhasil**. Tidak ada tes existing dihapus. WeeklyScheduleTest disesuaikan untuk memeriksa wire:confirm sebagai pengganti konfirmasi Alpine pada jalur Livewire.
- Browser automation dicoba: `cua.getState()` mengembalikan browsers=[] dan “The browser access host is unavailable”. Belum memverifikasi interaksi browser nyata, DnD + morphing, keyboard native, fokus setelah morphing, visual 375/768/1440px, atau dark mode secara langsung. Markup/style existing dipertahankan dan regresi server/JS lulus; ini tidak menggantikan QA visual.

## Hasil implementasi

Komponen `ResourceForm` memakai allowlist empat resource (schedules, notes, semesters, courses), identity Locked, Gate baru pada setiap render/save, data form terpisah dari ownership, serta redirect/flash existing. `ResourceActions` menjalankan authorize/rules/messages/after FormRequest existing, kemudian controller existing di dalam transaksi untuk CRUD. HTTP Redirector dipasang sementara di dalam try/finally agar response controller tidak memaksa skipRender pada delete inline; komponen sendiri yang memutuskan navigasi. Bila kelak FormRequest resource menambah prepareForValidation/withValidator/attributes/validationData khusus, adapter harus disesuaikan dan dites; request resource saat audit tidak memiliki hook tersebut. Authentication requests tidak memakai adapter ini.

`WorkspaceIndex` menyajikan controller data existing dengan protected request-local seed dengan allowlist view data, filters debounce, URL aliases, WithPagination, loading/offline/transport errors. Identitas parent Locked dan akses course tetap parent-scoped; query agregat IP/IPK/progress serta rating tetap existing. Graph memperoleh wire:key berdasarkan dataset untuk menginisialisasi ulang tooltip ketika data berubah. Overview memiliki tombol refresh, bukan polling permanen.

Task delete pada board berjalan lewat TaskFilters; konfirmasi server task-deleted memperbarui array/statistik Alpine. Board tetap di luar DOM TaskFilters dan memakai wire:ignore. Tidak mengubah PATCH DnD/status. Delete detail memakai DeleteRecord dan native POST/DELETE/CSRF tetap tersedia. Update/create masih redirect normal; navigasi normal memuat snapshot board baru.

`NoteRating` memilih store atau update berdasarkan rating milik authenticated user yang dicari ulang di server. Integer strict, unique constraint, owner/public rules dan withdrawal saat note menjadi private tetap controller/policy existing. Hanya preview bintang memakai Alpine. Angka tersimpan/aggregate berasal dari render server, tidak diubah optimistis. Statistik tidak dirender jika public note menjadi private. Komponen menampilkan error validasi, loading, offline dan kegagalan transport.

`NotificationCenter` menggunakan filter/pagination Livewire, reuses markRead/markAllRead existing; tidak menjalankan sync kedua, membuat notifikasi kedua, atau mengubah scheduler. Daftar dan indikator unread diperbarui hanya setelah aksi server berhasil.

Tetap Blade/Alpine: login/register, shell/sidebar/theme/search menu, main dashboard statis, DnD/status transport, clock Jakarta, note character counter, chart tooltip dan Target Grade Simulator. Simulator sudah memiliki debounce/abort/race handling serta endpoint backend existing; tidak ada alasan mengganti transport yang stabil hanya demi jumlah komponen Livewire. Tidak ada wire:navigate sehingga pergantian antara bundle standalone dan Livewire tetap aman.

## Cara QA lokal (tanpa data development otomatis)

Gunakan akun uji tersendiri jika mencoba create/update/delete manual. Buka /tasks untuk filter dan konfirmasi hapus; /schedules untuk search/day dan form; /notes untuk tab/filter/sort/pagination/form, lalu public note milik akun lain untuk rating; /academic/semesters untuk form, daftar course, hapus inline dan refresh ringkasan; /notifications untuk filter/unread. Periksa light/dark, keyboard dan tiga viewport. Setelah edit, halaman kembali ke detail existing. Untuk rollback, gunakan sumber baseline; jangan restore database atau menjalankan migration.

Batas sinkronisasi: tidak ada realtime lintas tab/websocket/polling. Perubahan tab lain terlihat setelah refresh/navigasi. Board Alpine masih memakai snapshot awal; gunakan reload halaman untuk memasukkan task yang dibuat/diedit tab lain. Guard submit per instance bukan idempotency global lintas replay request/tab. Kegagalan koneksi setelah server commit memerlukan reload untuk memastikan hasil, bukan asumsi bahwa write pasti gagal. Semua pengujian mutasi memakai SQLite testing :memory:; tidak melakukan create/delete data development otomatis.


## Daftar file sumber dibuat/diubah

- `app/Livewire/DeleteRecord.php`
- `app/Livewire/NoteRating.php`
- `app/Livewire/NotificationCenter.php`
- `app/Livewire/ResourceForm.php`
- `app/Livewire/TaskFilters.php`
- `app/Livewire/WorkspaceIndex.php`
- `app/Support/Livewire/PageSeed.php`
- `app/Support/Livewire/ResourceActions.php`
- `docs/livewire-full-migration-plan.md`
- `resources/js/kanban.js`
- `resources/js/livewire-demo.js`
- `resources/js/workspace-requests.js`
- `resources/views/academic/courses/form.blade.php`
- `resources/views/academic/courses/show.blade.php`
- `resources/views/academic/semesters/form.blade.php`
- `resources/views/academic/semesters/index.blade.php`
- `resources/views/academic/semesters/show.blade.php`
- `resources/views/components/academic/layout.blade.php`
- `resources/views/components/academic/progress.blade.php`
- `resources/views/components/academic/semester-card.blade.php`
- `resources/views/components/dashboard/topbar.blade.php`
- `resources/views/components/editor/detail-actions.blade.php`
- `resources/views/components/notes/card.blade.php`
- `resources/views/components/notes/layout.blade.php`
- `resources/views/components/notes/pagination.blade.php`
- `resources/views/components/notes/rating-panel.blade.php`
- `resources/views/components/schedules/class-card.blade.php`
- `resources/views/components/schedules/today-panel.blade.php`
- `resources/views/components/tasks/kanban-card.blade.php`
- `resources/views/livewire/delete-record.blade.php`
- `resources/views/livewire/note-rating.blade.php`
- `resources/views/livewire/notification-center.blade.php`
- `resources/views/livewire/resource-form.blade.php`
- `resources/views/livewire/resources/courses-form.blade.php`
- `resources/views/livewire/resources/courses-index.blade.php`
- `resources/views/livewire/resources/notes-form.blade.php`
- `resources/views/livewire/resources/notes-index.blade.php`
- `resources/views/livewire/resources/schedules-form.blade.php`
- `resources/views/livewire/resources/schedules-index.blade.php`
- `resources/views/livewire/resources/semesters-form.blade.php`
- `resources/views/livewire/resources/semesters-index.blade.php`
- `resources/views/livewire/task-filters.blade.php`
- `resources/views/livewire/workspace-index.blade.php`
- `resources/views/notes/_form.blade.php`
- `resources/views/notes/create.blade.php`
- `resources/views/notes/edit.blade.php`
- `resources/views/notes/index.blade.php`
- `resources/views/notes/show.blade.php`
- `resources/views/notifications/index.blade.php`
- `resources/views/schedules/_form.blade.php`
- `resources/views/schedules/create.blade.php`
- `resources/views/schedules/edit.blade.php`
- `resources/views/schedules/index.blade.php`
- `resources/views/schedules/show.blade.php`
- `resources/views/tasks/index.blade.php`
- `resources/views/tasks/show.blade.php`
- `tests/Feature/LivewireWorkspaceTest.php`
- `tests/Feature/WeeklyScheduleTest.php`
- `tests/JavaScript/workspace-livewire.test.mjs`

Output generated: `public/build/manifest.json` dan assets Vite. Tidak ada perubahan Composer/NPM manifest, route, controller, model, FormRequest, policy, service akademik/notifikasi, migration, atau scheduler.
