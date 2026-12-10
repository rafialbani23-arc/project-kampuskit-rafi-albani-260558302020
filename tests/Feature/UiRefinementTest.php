<?php

use App\Models\BudgetTransaction;
use App\Models\CampusEvent;
use App\Models\CampusPreference;
use App\Models\EmergencyContact;
use App\Models\ForumTopic;
use App\Models\MarketListing;
use App\Models\MonthlyBudget;
use App\Models\Note;
use App\Models\Opportunity;
use App\Models\Task;
use App\Models\User;
use App\Support\Campus\CreatePages;
use App\Support\Campus\EditPages;
use App\Support\Campus\Modules;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Livewire\Mechanisms\FrontendAssets\FrontendAssets;

uses(RefreshDatabase::class);

function uiSampleWorkspace(): array
{
    $u = User::factory()->create(['name' => 'Dara Mahasiswa', 'email' => 'dara@example.test']);
    CampusPreference::forceCreate(['user_id' => $u->id, 'theme' => 'light', 'schedule_notifications' => false, 'event_notifications' => false]);
    $task = null;
    foreach ([['Revisi proposal penelitian', 'in_progress', 'high', '2026-11-03'], ['Ringkas materi pertemuan kelima', 'todo', 'medium', '2026-11-02'], ['Kumpulkan laporan praktikum', 'done', 'low', '2026-11-01']] as [$title,$status,$priority,$deadline]) {
        $task = Task::factory()->for($u)->create(compact('title', 'status', 'priority', 'deadline'));
    }
    $schedule = $u->schedules()->create(['course_name' => 'Metode Penelitian', 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:40', 'lecturer' => 'Dosen contoh', 'room' => 'Gedung B / 204']);
    $u->schedules()->create(['course_name' => 'Statistika Terapan', 'day_of_week' => 3, 'start_time' => '13:00', 'end_time' => '14:40', 'room' => 'Laboratorium 2']);
    $note = Note::factory()->for($u)->create(['title' => 'Metode penelitian: dari pertanyaan ke rancangan', 'course_name' => 'Metode Penelitian', 'visibility' => 'private', 'content' => 'Catatan perkuliahan tentang rancangan penelitian. '.str_repeat('Susun pertanyaan yang jelas dan pilih metode yang sesuai. ', 6)]);
    $public = Note::factory()->create(['title' => 'Panduan singkat analisis data', 'visibility' => 'public', 'course_name' => 'Statistika', 'content' => str_repeat('Periksa asumsi sebelum memilih metode analisis. ', 12)]);
    $public->ratings()->forceCreate(['user_id' => $u->id, 'rating' => 4]);
    $semester = $u->academicSemesters()->create(['name' => 'Semester 1', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $course = null;
    foreach ([['Pengantar Statistika', 3, 'A'], ['Metode Penelitian', 3, 'AB'], ['Praktikum', 2, null], ['Dasar Komputasi', 2, 'B']] as [$name,$credits,$grade]) {
        $course = $semester->courses()->create(['course_name' => $name, 'credits' => $credits, 'grade' => $grade]);
    }
    foreach ([['Uang bulanan', 'income', 'pemasukan', 1700000], ['Belanja mingguan', 'expense', 'makan', 171000], ['Buku referensi', 'expense', 'kuliah', 85000]] as [$title,$type,$category,$amount]) {
        BudgetTransaction::forceCreate(['user_id' => $u->id, 'title' => $title, 'type' => $type, 'category' => $category, 'amount' => $amount, 'occurred_on' => '2026-11-02']);
    }
    MonthlyBudget::forceCreate(['user_id' => $u->id, 'month' => '2026-11', 'amount' => 1500000]);
    foreach (['Magang desain produk', 'Beasiswa riset mahasiswa', 'Asisten pengembangan web'] as $title) {
        Opportunity::forceCreate(['user_id' => $u->id, 'title' => $title, 'type' => str_contains($title, 'Beasiswa') ? 'scholarship' : 'internship', 'organization' => 'Organisasi contoh', 'location' => 'Daring / hybrid', 'description' => 'Informasi contoh untuk pengujian tampilan, bukan lowongan aktif.', 'deadline' => '2026-11-20', 'url' => 'https://example.org']);
    }
    foreach (['Diskusi riset lintas jurusan', 'Kompetisi produk mahasiswa'] as $title) {
        CampusEvent::forceCreate(['user_id' => $u->id, 'title' => $title, 'type' => 'academic', 'organization' => 'Komunitas contoh', 'location' => 'Aula kampus', 'description' => 'Kegiatan contoh untuk pengujian UI.', 'starts_at' => '2026-11-15 10:00', 'deadline' => '2026-11-12']);
    }
    foreach ([['Buku statistika, edisi kuliah', 'books', 45000], ['Lampu meja belajar', 'furniture', 65000], ['Keyboard ringkas untuk belajar', 'electronics', 125000]] as [$title,$category,$price]) {
        MarketListing::forceCreate(['user_id' => $u->id, 'title' => $title, 'category' => $category, 'price' => $price, 'description' => 'Barang contoh untuk pengujian tampilan. Kondisi baik; lihat detail dan periksa sebelum membeli.', 'status' => 'available', 'contact_type' => 'email', 'contact_value' => 'contoh@example.test', 'allow_contact' => false]);
    }
    $topic = ForumTopic::forceCreate(['user_id' => $u->id, 'title' => 'Bagaimana menentukan topik penelitian yang cukup spesifik?', 'category' => 'research', 'body' => 'Diskusi contoh. Saya sedang mempersempit pertanyaan penelitian untuk proposal.']);
    $topic->replies()->forceCreate(['user_id' => $u->id, 'body' => 'Mulai dari satu pertanyaan yang bisa diuji.']);
    ForumTopic::forceCreate(['user_id' => $u->id, 'title' => 'Kelompok belajar statistika pekan ini', 'category' => 'course', 'body' => 'Diskusi contoh untuk tampilan.']);
    EmergencyContact::forceCreate(['user_id' => $u->id, 'name' => 'Kontak panitia (contoh pengujian)', 'category' => 'campus', 'phone' => '0800000000', 'visibility' => 'private', 'notes' => 'Data sintetis untuk pengujian, bukan nomor layanan resmi.']);

    return compact('u', 'task', 'schedule', 'note', 'public', 'semester', 'course');
}

it('uses specific workspace layouts and retains the existing interactive controls', function () {
    $this->travelTo(Carbon::parse('2026-11-02 08:00', 'Asia/Jakarta'));
    $s = uiSampleWorkspace();
    $this->actingAs($s['u']);
    $this->get('/budget')->assertOk()->assertSee('budget-ledger', false)->assertSee('Transaksi bulan ini')->assertSee(route('campus.budget.create'), false)->assertDontSee('id="budget-editor"', false);
    $this->get('/marketplace')->assertOk()->assertSee('market-description', false)->assertSee(route('campus.marketplace.create'), false)->assertDontSee('contoh@example.test');
    $this->get('/events')->assertOk()->assertSee('data-collection="events"', false)->assertSee('event-date', false);
    $this->get('/opportunities')->assertOk()->assertSee('data-collection="opportunities"', false)->assertDontSee('href="'.route('campus.opportunities.create').'"', false)->assertDontSee('id="discovery-editor"', false);
    $this->get('/forum')->assertOk()->assertSee(route('campus.forum.create'), false)->assertDontSee('id="forum-editor"', false);
    $this->get('/hotline')->assertOk()->assertDontSee('href="'.route('campus.hotline.create').'"', false)->assertDontSee('id="hotline-editor"', false)->assertSee('tel:0800000000', false);
    $this->get('/dashboard')->assertOk()->assertDontSee('Segera Hadir')->assertSee(route('notes.create'), false)->assertSee('Ringkasan kuliahmu.');
    $this->travelBack();
});

it('renders the complete visual review inventory using isolated fixtures', function () {
    Vite::useHotFile('/tmp/kampuskit-ui-no-hot');
    $this->travelTo(Carbon::parse('2026-11-02 08:00', 'Asia/Jakarta'));
    $capture = function ($name, $url) {
        // Each snapshot represents a separate browser request, with its own assets.
        $assets = app(FrontendAssets::class);
        $assets->hasRenderedStyles = false;
        $assets->hasRenderedScripts = false;
        $response = $this->get($url)->assertOk();
        if (getenv('KAMPUSKIT_UI_CAPTURE')) {
            $dir = '/tmp/kampuskit-ui-snapshots';
            if (! is_dir($dir)) {
                mkdir($dir, 0700, true);
            }file_put_contents($dir.'/'.$name.'.html', str_replace(rtrim(url('/'), '/').'/', 'file://'.public_path().'/', $response->getContent()));
        }

        return $response;
    };
    foreach (['welcome' => '/', 'login' => '/login', 'register' => '/register'] as $name => $url) {
        $capture($name, $url);
    }
    $s = uiSampleWorkspace();
    $this->actingAs($s['u']);
    $pages = ['dashboard' => '/dashboard', 'tasks' => '/tasks', 'task-create' => '/tasks/create', 'task-edit' => route('tasks.edit', $s['task']), 'task-detail' => route('tasks.show', $s['task']), 'schedules' => '/schedules', 'schedule-create' => '/schedules/create', 'schedule-edit' => route('schedules.edit', $s['schedule']), 'schedule-detail' => route('schedules.show', $s['schedule']), 'notes' => '/notes', 'notes-public' => '/notes?tab=public', 'note-create' => '/notes/create', 'note-edit' => route('notes.edit', $s['note']), 'note-detail' => route('notes.show', $s['public']), 'academic' => '/academic/semesters', 'semester' => route('academic.semesters.show', $s['semester']), 'semester-create' => '/academic/semesters/create', 'course-edit' => route('academic.semesters.courses.edit', [$s['semester'], $s['course']]), 'simulator' => '/academic/simulator', 'notifications' => '/notifications'];
    foreach (Modules::ALL as $key => $definition) {
        $pages[$key] = $definition[1];
    }
    foreach (CreatePages::ALL as $module => $page) {
        $pages[$module.'-create'] = route('campus.'.$module.'.create');
    }
    foreach (EditPages::ALL as $module => $page) {
        $record = $page[1]::where('user_id', $s['u']->id)->first();
        if ($record) {
            $pages[$module.'-edit'] = route('campus.'.$module.'.edit', $record);
        }
    }
    $listing = MarketListing::where('user_id', $s['u']->id)->firstOrFail();
    $pages['marketplace-create'] = route('campus.marketplace.create');
    $pages['marketplace-edit'] = route('campus.marketplace.edit', $listing);
    $pages['semester-edit'] = route('academic.semesters.edit', $s['semester']);
    $pages['course-create'] = route('academic.semesters.courses.create', $s['semester']);
    $pages['course-detail'] = route('academic.semesters.courses.show', [$s['semester'], $s['course']]);
    foreach ($pages as $name => $url) {
        $role = str_starts_with($name, 'opportunities-') || str_starts_with($name, 'events-') || in_array($name, ['task-create', 'schedule-create', 'hotline-create']) ? User::ROLE_ADMIN : (in_array($name, ['semester-create', 'semester-edit', 'course-create', 'course-edit']) ? User::ROLE_ADMIN : User::ROLE_USER);
        $s['u']->forceFill(['role' => $role])->save();
        $this->actingAs($s['u']->fresh());
        $response = $capture($name, $url);
        $response->assertSee('x-data="dashboard"', false)->assertSee('sidebarTrigger', false);
    }
    $s['u']->forceFill(['role' => User::ROLE_ADMIN])->save();
    $this->actingAs($s['u']->fresh());
    $capture('admin', route('admin.dashboard'))->assertSee('Akun pengguna');
    $student = User::factory()->create(['name' => 'Mahasiswa Pengujian']);
    $semester = $student->academicSemesters()->create(['name' => 'Semester resmi', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $course = $semester->courses()->create(['course_name' => 'Analisis data', 'credits' => 3, 'grade' => 'AB']);
    foreach (['admin-audit' => route('admin.audit.index'), 'admin-moderation' => route('admin.moderation.index'), 'admin-students' => route('admin.students.index'), 'admin-student' => route('admin.students.show', $student), 'admin-semester' => route('admin.students.semesters.show', [$student, $semester]), 'admin-semester-create' => route('admin.students.semesters.create', $student), 'admin-course-edit' => route('admin.students.semesters.courses.edit', [$student, $semester, $course]), 'admin-user-edit' => route('admin.users.edit', $student), 'admin-assignments' => route('admin.assignments.index'), 'admin-assignment-create' => route('admin.assignments.create', ['student' => $student->id])] as $name => $url) {
        $capture($name, $url);
    }
    $this->travelBack();
});
