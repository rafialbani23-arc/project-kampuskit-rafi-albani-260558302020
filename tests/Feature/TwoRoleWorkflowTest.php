<?php

use App\Livewire\Campus\Forum;
use App\Livewire\Campus\Marketplace;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\MarketListing;
use App\Models\Note;
use App\Models\NoteRating;
use App\Models\ReviewRequest;
use App\Models\User;
use App\Notifications\ReviewRequestUpdated;
use App\Services\AcademicGpaCalculator;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

function twoRoleAdmin(): User
{
    return catalogAdministrator(User::factory()->create());
}
function reviewAcademic(User $user): array
{
    $semester = $user->academicSemesters()->create(['name' => 'Semester resmi', 'academic_year' => '2026/2027', 'semester_number' => 1]);
    $course = $semester->courses()->create(['course_name' => 'Matematika', 'credits' => 3, 'grade' => 'B']);

    return [$semester, $course];
}
function totpAccount(User $user): User
{
    app(EnableTwoFactorAuthentication::class)($user);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();

    return $user;
}
function codeFor(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
}

it('offers exactly two roles and never grants legacy or unknown roles admin access', function ($role) {
    expect(array_keys(User::ROLE_LABELS))->toBe(['user', 'admin']);
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();
    $this->actingAs($user)->get('/admin')->assertForbidden();
    $this->get('/admin/students')->assertForbidden();
    $this->get('/admin/reviews')->assertForbidden();
    expect($user->managesAcademics())->toBeFalse();
})->with(['academic_staff', 'superadmin', '']);

it('keeps one admin navigation across management and personal pages without exposing it to students', function () {
    $admin = twoRoleAdmin();
    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('data-workspace="admin"', false)->assertSee('Kelola mahasiswa')->assertSee('Kelola kampus')->assertSee('Pribadi')->assertDontSee('Ruang pribadi saya')->assertDontSee('Workspace pribadi')->assertDontSee('Petugas akademik')->assertDontSee('Ringkasan kuliahmu.');
    $this->get('/dashboard')->assertOk()->assertSee('data-workspace="admin"', false)->assertSee('Kelola mahasiswa')->assertSee('Ringkasan kuliahmu.');
    $student = User::factory()->create();
    $this->actingAs($student)->get('/dashboard')->assertOk()->assertDontSee(route('admin.dashboard'), false)->assertSee('Pengaturan')->assertDontSee('Pengajuan saya');
});

it('rejects legacy role selection and invalidates target sessions after an authorized role change', function () {
    $admin = twoRoleAdmin();
    $student = User::factory()->create();
    $this->actingAs($admin)->put(route('admin.users.update', $student), ['role' => 'academic_staff', 'current_password' => 'password', 'confirm_access' => '1'])->assertSessionHasErrors('role');
    $this->put(route('admin.users.update', $student), ['role' => 'admin', 'current_password' => 'password', 'confirm_access' => '1'])->assertRedirect();
    expect($student->fresh()->isAdmin())->toBeTrue()->and($student->fresh()->remember_token)->not->toBeNull();
    expect(DB::table('academic_audit_logs')->where('action', 'role_changed')->count())->toBe(1);
});

it('revokes authenticated sessions after their stored privileges or password change', function () {
    $user = twoRoleAdmin();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
    $user->forceFill(['role' => 'user'])->save();
    $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
});

it('sets up confirmed encrypted TOTP with a password and hides secrets outside the setup window', function () {
    $admin = twoRoleAdmin();
    $this->actingAs($admin)->post(route('account.security.enable'), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
    expect($admin->fresh()->two_factor_secret)->toBeNull();
    $this->post(route('account.security.enable'), ['current_password' => 'password'])->assertRedirect();
    $admin->refresh();
    $plain = Fortify::currentEncrypter()->decrypt($admin->two_factor_secret);
    expect($plain)->not->toBe($admin->two_factor_secret)->and($admin->toArray())->not->toHaveKeys(['two_factor_secret', 'two_factor_recovery_codes'])->and($admin->hasEnabledTwoFactorAuthentication())->toBeFalse();
    $this->get(route('account.security.index'))->assertOk()->assertSee($plain)->assertHeader('Cache-Control', 'no-store, private');
    $this->post(route('account.security.confirm'), ['code' => codeFor($admin)])->assertRedirect();
    expect($admin->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
    $this->get('/admin')->assertOk();
    $this->post(route('account.security.enable'), ['current_password' => 'password'])->assertForbidden();
    $this->withSession(['security.setup_until' => 0])->get(route('account.security.index'))->assertOk()->assertDontSee($plain)->assertDontSee($admin->recoveryCodes()[0]);
});

it('requires the second factor on login and on direct Livewire traffic', function () {
    $admin = totpAccount(twoRoleAdmin());
    $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
    $this->get('/admin')->assertRedirect(route('two-factor.challenge'));
    $this->postJson(app('livewire')->getUpdateUri(), [])->assertForbidden()->assertJsonPath('redirect', route('two-factor.challenge'));
    $this->post(route('two-factor.verify'), ['code' => 'invalid'])->assertSessionHasErrors('code')->assertSessionMissing('_old_input.code');
    $this->post(route('two-factor.verify'), ['code' => codeFor($admin)])->assertRedirect('/admin');
    $this->get('/admin')->assertOk();
});

it('accepts a recovery code once and does not allow password-only reenrollment or disable', function () {
    $admin = totpAccount(twoRoleAdmin());
    $code = $admin->recoveryCodes()[0];
    $this->actingAs($admin)->post(route('account.security.enable'), ['current_password' => 'password'])->assertForbidden();
    $this->delete(route('account.security.disable'), ['current_password' => 'password'])->assertForbidden();
    $this->post(route('two-factor.verify'), ['recovery_code' => $code])->assertRedirect('/admin');
    expect($admin->fresh()->recoveryCodes())->not->toContain($code);
    $this->withSession(['security.two_factor' => ''])->post(route('two-factor.verify'), ['recovery_code' => $code])->assertSessionHasErrors('code');
});

it('expires setup confirmation and limits repeated second factor guesses', function () {
    $admin = twoRoleAdmin();
    app(EnableTwoFactorAuthentication::class)($admin);
    $this->actingAs($admin)->withSession(['security.setup_until' => now()->subMinute()->timestamp])->post(route('account.security.confirm'), ['code' => codeFor($admin)])->assertForbidden();
    $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
    for ($i = 0; $i < 5; $i++) {
        $this->postJson(route('two-factor.verify'), ['code' => 'bad'])->assertUnprocessable();
    }
    $this->postJson(route('two-factor.verify'), ['code' => 'bad'])->assertStatus(429);
});

it('enforces production security requirements without blocking logout or setup routes', function () {
    config(['security.require_verified_email' => true, 'security.require_admin_two_factor' => true]);
    $admin = twoRoleAdmin();
    $admin->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($admin)->get('/admin')->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk();
    $admin->forceFill(['email_verified_at' => now()])->save();
    $this->get('/admin')->assertRedirect(route('account.security.index'));
    $this->get(route('account.security.index'))->assertOk();
    $this->post('/logout')->assertRedirect('/login');
});

it('uses signed recipient-specific email verification and throttled resend', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
    Notification::assertSentTo($user, VerifyEmail::class);
    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->get($url)->assertRedirect('/dashboard');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $other = User::factory()->unverified()->create();
    $this->actingAs($other)->get($url)->assertForbidden();
    $this->get(str_replace('hash=', 'hash=broken', $url))->assertForbidden();
});

it('recovers passwords with the native broker without revealing whether an email exists', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->from('/forgot-password')->post(route('password.email'), ['email' => $user->email])->assertRedirect('/forgot-password');
    $message = session('status');
    Notification::assertSentTo($user, ResetPassword::class);
    $this->post(route('password.email'), ['email' => 'missing@example.test'])->assertSessionHas('status', $message);
    $token = Password::createToken($user);
    $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'NewPassword1234', 'password_confirmation' => 'NewPassword1234'])->assertRedirect('/login');
    expect(Hash::check('NewPassword1234', $user->fresh()->password))->toBeTrue();
    $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'OtherPassword1234', 'password_confirmation' => 'OtherPassword1234'])->assertSessionHasErrors('email');
});

it('accepts an owned academic correction once without mutating grades or GPA', function () {
    $student = User::factory()->create();
    [$semester, $course] = reviewAcademic($student);
    $payload = ['kind' => 'academic_correction', 'subject_type' => 'course', 'subject_id' => $course->id, 'reason' => 'Nilai ujian yang tercatat berbeda dengan hasil dosen.'];
    $before = app(AcademicGpaCalculator::class)->forUser($student);
    $this->actingAs($student)->get(route('reviews.create', $payload))->assertOk()->assertSee('Matematika')->assertSee('Penjelasan');
    $this->post(route('reviews.store'), $payload)->assertRedirect(route('reviews.index'));
    $this->post(route('reviews.store'), $payload)->assertRedirect(route('reviews.index'));
    expect(ReviewRequest::count())->toBe(1)->and(ReviewRequest::sole()->requester_id)->toBe($student->id)->and($course->fresh()->grade)->toBe('B')->and(app(AcademicGpaCalculator::class)->forUser($student))->toBe($before);
});

it('rejects forged ownership cross-user corrections and unknown subject types', function () {
    $student = User::factory()->create();
    [$semester, $course] = reviewAcademic(User::factory()->create());
    $payload = ['kind' => 'academic_correction', 'subject_type' => 'course', 'subject_id' => $course->id, 'reason' => 'Mohon periksa data akademik tersebut.'];
    $this->actingAs($student)->postJson(route('reviews.store'), $payload)->assertNotFound();
    $this->postJson(route('reviews.store'), [...$payload, 'requester_id' => $student->id])->assertUnprocessable()->assertJsonValidationErrors('requester_id');
    $this->postJson(route('reviews.store'), [...$payload, 'subject_type' => 'users'])->assertUnprocessable();
    expect(ReviewRequest::count())->toBe(0);
});

it('protects private notes from report forms and admin moderation', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    $note = Note::factory()->for($owner)->create(['visibility' => 'private']);
    $payload = ['kind' => 'content_report', 'subject_type' => 'notes', 'subject_id' => $note->id, 'reason' => 'Konten ini perlu ditinjau oleh admin.'];
    $this->actingAs($viewer)->get(route('reviews.create', $payload))->assertNotFound();
    $this->postJson(route('reviews.store'), $payload)->assertNotFound();
    $this->actingAs(twoRoleAdmin())->delete(route('admin.moderation.destroy', ['notes', $note->id]), ['reason' => 'Tidak boleh mengakses private'])->assertNotFound();
    expect($note->fresh()->moderated_at)->toBeNull();
});

it('isolates report details and safely escapes submitted text', function () {
    $student = User::factory()->create();
    $note = Note::factory()->create(['visibility' => 'public']);
    $this->actingAs($student)->post(route('reviews.store'), ['kind' => 'content_report', 'subject_type' => 'notes', 'subject_id' => $note->id, 'reason' => '<script>alert("secret report")</script>'])->assertRedirect();
    $record = ReviewRequest::sole();
    $this->get(route('reviews.show', $record))->assertOk()->assertSee($record->reason)->assertDontSee($record->reason, false);
    $this->actingAs(User::factory()->create())->get(route('reviews.show', $record))->assertNotFound();
    $this->get('/requests')->assertOk()->assertDontSee('secret report');
    $this->get(route('admin.reviews.show', $record))->assertForbidden();
});

it('reviews submissions atomically and notifies only the requester without changing academic data', function () {
    $student = User::factory()->create();
    [$semester, $course] = reviewAcademic($student);
    $record = ReviewRequest::forceCreate(['requester_id' => $student->id, 'kind' => 'academic_correction', 'subject_type' => 'course', 'subject_id' => $course->id, 'reason' => 'Mohon periksa kembali nilai praktikum.']);
    $admin = twoRoleAdmin();
    $this->actingAs($admin)->get(route('admin.reviews.show', $record))->assertOk()->assertSee('Periksa data terkait');
    $this->put(route('admin.reviews.update', $record), ['status' => 'resolved', 'response' => 'Nilai sudah diperiksa sesuai dokumen pengajar.'])->assertRedirect();
    expect($record->fresh()->status)->toBe('resolved')->and($course->fresh()->grade)->toBe('B')->and($student->notifications()->count())->toBe(1)->and($admin->notifications()->count())->toBe(0);
    $this->put(route('admin.reviews.update', $record), ['status' => 'rejected', 'response' => 'Percobaan tinjauan kedua tidak diizinkan.'])->assertStatus(409);
    expect($student->notifications()->count())->toBe(1)->and(DB::table('academic_audit_logs')->where('subject_type', 'review')->count())->toBe(1);
    $this->actingAs($student)->get('/notifications')->assertOk()->assertSee('Lihat pengajuan')->assertDontSee('Tugas sudah tidak tersedia.');
});

it('rolls back report responses when their audit cannot be written', function () {
    $student = User::factory()->create();
    [$semester] = reviewAcademic($student);
    $record = ReviewRequest::forceCreate(['requester_id' => $student->id, 'kind' => 'academic_correction', 'subject_type' => 'semester', 'subject_id' => $semester->id, 'reason' => 'Tahun akademik sepertinya perlu dikoreksi.']);
    DB::unprepared("CREATE TRIGGER reject_review_audit BEFORE INSERT ON academic_audit_logs BEGIN SELECT RAISE(ABORT, 'unavailable'); END");
    $this->actingAs(twoRoleAdmin())->putJson(route('admin.reviews.update', $record), ['status' => 'resolved', 'response' => 'Data tersebut sudah selesai diperiksa.'])->assertStatus(500);
    expect($record->fresh()->status)->toBe('pending')->and($student->notifications()->count())->toBe(0);
});

it('hides and restores public notes without losing content ratings or ownership', function () {
    $owner = User::factory()->create();
    $reader = User::factory()->create();
    $note = Note::factory()->for($owner)->create(['visibility' => 'public']);
    $rating = $note->ratings()->forceCreate(['user_id' => $reader->id, 'rating' => 4]);
    $admin = twoRoleAdmin();
    $this->actingAs($admin)->delete(route('admin.moderation.destroy', ['notes', $note->id]), ['reason' => 'Perlu pemeriksaan sumber materi'])->assertRedirect();
    $this->delete(route('admin.moderation.destroy', ['notes', $note->id]), ['reason' => 'Ulang permintaan aman'])->assertRedirect();
    expect(Note::find($note->id))->toBeNull()->and($note->fresh()->content)->toBe($note->content)->and(NoteRating::find($rating->id))->not->toBeNull();
    $this->actingAs($reader)->get(route('notes.show', $note))->assertNotFound();
    $this->get('/notes?tab=public')->assertOk()->assertDontSee($note->title);
    $this->actingAs($admin)->get(route('admin.moderation.index', ['state' => 'hidden']))->assertOk()->assertSee($note->title)->assertSee('Pulihkan konten');
    $this->put(route('admin.moderation.restore', ['notes', $note->id]), ['reason' => 'Sumber materi sudah diperiksa'])->assertRedirect();
    expect(Note::find($note->id))->not->toBeNull()->and(DB::table('academic_audit_logs')->where('subject_type', 'moderation_notes')->count())->toBe(2);
    $this->actingAs($reader)->get(route('notes.show', $note))->assertOk();
});

it('prevents hidden forum topics replies and marketplace listings from leaking through Livewire', function () {
    $owner = User::factory()->create();
    $topic = ForumTopic::forceCreate(['user_id' => $owner->id, 'title' => 'Topik diperiksa', 'category' => 'course', 'body' => 'Isi topik']);
    $reply = $topic->replies()->forceCreate(['user_id' => $owner->id, 'body' => 'Balasan yang disembunyikan']);
    $listing = MarketListing::forceCreate(['user_id' => $owner->id, 'title' => 'Barang diperiksa', 'description' => 'Barang', 'category' => 'books', 'price' => 10, 'status' => 'available', 'contact_type' => 'email', 'contact_value' => 'secret@example.test']);
    $admin = twoRoleAdmin();
    $this->actingAs($admin)->delete(route('admin.moderation.destroy', ['topics', $topic->id]), ['reason' => 'Tinjau topik tersebut'])->assertRedirect();
    $this->delete(route('admin.moderation.destroy', ['marketplace', $listing->id]), ['reason' => 'Tinjau barang tersebut'])->assertRedirect();
    expect(ForumReply::find($reply->id))->toBeNull();
    Livewire::actingAs($owner)->test(Forum::class)->assertDontSee('Topik diperiksa')->call('open', $topic->id)->assertNotFound();
    Livewire::actingAs($owner)->test(Marketplace::class)->assertDontSee('Barang diperiksa')->call('revealContact', $listing->id)->assertNotFound();
    $this->actingAs($owner)->get(route('campus.market-image', $listing))->assertNotFound();
});

it('remains safe and informative before the new migrations are deployed', function () {
    Schema::drop('review_requests');
    $this->actingAs(User::factory()->create())->get('/requests')->assertOk()->assertSee('menunggu penerapan migration');
    $this->post('/requests', [])->assertSessionHasErrors();
    $this->actingAs(twoRoleAdmin())->get('/admin/reviews')->assertOk()->assertSee('menunggu penerapan migration');
    Schema::table('notes', fn ($table) => $table->dropIndex('notes_moderated_at_index'));
    Schema::table('notes', fn ($table) => $table->dropColumn('moderated_at'));
    app()->forgetScopedInstances();
    $note = Note::factory()->create(['visibility' => 'public']);
    $this->delete(route('admin.moderation.destroy', ['notes', $note->id]), ['reason' => 'Periksa migration terlebih dahulu'])->assertStatus(503);
    expect(Note::find($note->id))->not->toBeNull();
});

it('renders the recipient notification count consistently across shared academic and administration layouts', function () {
    $student = User::factory()->create();
    [$semester, $course] = reviewAcademic($student);
    $review = ReviewRequest::forceCreate(['requester_id' => $student->id, 'kind' => 'academic_correction', 'subject_type' => 'course', 'subject_id' => $course->id, 'reason' => 'Pengajuan untuk pengujian notifikasi.', 'status' => 'resolved']);
    $student->notify(new ReviewRequestUpdated($review));
    $this->actingAs($student);
    foreach (['/academic/semesters', '/requests', '/account/security'] as $path) {
        $this->get($path)->assertOk()->assertSee('aria-label="Notifikasi, 1 belum dibaca"', false);
    }
    $this->actingAs(twoRoleAdmin())->get('/admin')->assertOk()->assertSee('aria-label="Notifikasi, 0 belum dibaca"', false)->assertDontSee('Pengajuan untuk pengujian notifikasi.');
});

it('paginates review queues deterministically and preserves allowed status filters', function () {
    $student = User::factory()->create();
    [$semester, $course] = reviewAcademic($student);
    for ($i = 0; $i < 22; $i++) {
        ReviewRequest::forceCreate(['requester_id' => $student->id, 'kind' => 'academic_correction', 'subject_type' => 'course', 'subject_id' => $course->id, 'reason' => 'Riwayat pengajuan contoh '.$i, 'status' => 'resolved']);
    }
    $this->actingAs(twoRoleAdmin())->get('/admin/reviews?status=resolved&kind=academic_correction')->assertOk()->assertViewHas('rows', fn ($rows) => $rows->total() === 22 && $rows->count() === 20)->assertSee('status=resolved', false);
    $this->get('/admin/reviews?status=resolved&page=2')->assertOk()->assertViewHas('rows', fn ($rows) => $rows->count() === 2);
    $this->getJson('/admin/reviews?status=invalid')->assertUnprocessable();
});

it('enforces csrf on new security review and restore mutations', function () {
    $this->actingAs(twoRoleAdmin());
    $this->app['env'] = 'local';
    try {
        $this->post(route('account.security.enable'), ['current_password' => 'password'])->assertStatus(419);
        $this->post(route('reviews.store'), [])->assertStatus(419);
        $this->put(route('admin.moderation.restore', ['notes', 1]), ['reason' => 'Pengujian CSRF'])->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
});

it('binds recovery-code access to the current account password and verified second-factor session', function () {
    $owner = totpAccount(twoRoleAdmin());
    $other = totpAccount(twoRoleAdmin());
    $this->actingAs($owner)->post(route('account.security.recovery'), ['current_password' => 'password'])->assertForbidden();
    $this->withSession(['security.two_factor' => hash('sha256', $other->two_factor_secret)])
        ->post(route('account.security.recovery'), ['current_password' => 'password', 'user_id' => $other->id])->assertForbidden();
    $stamp = hash('sha256', $owner->two_factor_secret);
    $this->withSession(['security.two_factor' => $stamp])
        ->post(route('account.security.recovery'), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
    $this->withSession(['security.two_factor' => $stamp])
        ->post(route('account.security.recovery'), ['current_password' => 'password', 'user_id' => $other->id])->assertRedirect(route('account.security.index'));
    $this->get(route('account.security.index'))->assertOk()->assertSee($owner->recoveryCodes()[0])->assertDontSee($other->recoveryCodes()[0]);
});
