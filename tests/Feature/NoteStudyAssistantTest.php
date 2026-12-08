<?php

use App\Livewire\NoteStudyAssistant;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['study-ai.provider' => 'openai', 'study-ai.enabled' => true, 'study-ai.key' => 'test-secret-not-for-browser', 'study-ai.model' => 'gpt-6.1-terra']);
    Http::preventStrayRequests();
    Cache::flush();
    $this->user = User::factory()->create();
    $this->note = Note::factory()->for($this->user)->create(['title' => 'Algoritma', 'content' => 'Algoritma adalah urutan langkah untuk menyelesaikan masalah.']);
});

function studyResponse(array $result, string $status = 'completed'): array
{
    return ['status' => $status, 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($result)]]]]];
}

function studyResult(string $mode): array
{
    return ['title' => 'Belajar algoritma', 'content' => 'Urutan langkah yang terstruktur.', 'questions' => $mode === 'quiz' ? array_map(fn ($i) => ['question' => 'Soal '.$i, 'answer' => 'Jawaban '.$i, 'explanation' => 'Pembahasan '.$i], range(1, 5)) : []];
}

it('generates each study mode without changing source data or sending account information', function (string $mode) {
    Http::fake(['api.openai.com/*' => Http::response(studyResponse(studyResult($mode)))]);
    $before = $this->note->fresh()->getRawOriginal();
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('mode', $mode)->set('consent', true)->call('generate')
        ->assertHasNoErrors()->assertSet('result', studyResult($mode))->assertSee('Belajar algoritma');
    expect($this->note->fresh()->getRawOriginal())->toBe($before);
    Http::assertSent(function ($request) {
        $input = json_decode($request['input'][0]['content'], true);

        return $request->url() === 'https://api.openai.com/v1/responses'
            && $request['store'] === false
            && $request['text']['format']['strict'] === true
            && $input === ['title' => $this->note->title, 'course' => $this->note->course_name, 'content' => $this->note->content]
            && ! str_contains(json_encode($request->data()), $this->user->email);
    });
    Http::assertSentCount(1);
})->with(['summary', 'explain', 'quiz']);

it('requires consent and an allowed mode before sending', function () {
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->call('generate')->assertHasErrors(['consent'])
        ->set('consent', true)->set('mode', 'delete-all')->call('generate')->assertHasErrors(['mode']);
    Http::assertNothingSent();
});

it('shows the disabled state without credentials and never exposes a key', function () {
    config(['study-ai.key' => '']);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->assertSee('Koneksi AI belum aktif')->set('consent', true)->call('generate')->assertHasErrors(['assistant']);
    Http::assertNothingSent();
    config(['study-ai.key' => 'test-secret-not-for-browser']);
    $this->actingAs($this->user)->get(route('notes.show', $this->note))->assertOk()->assertSee('Asisten belajar')->assertDontSee('test-secret-not-for-browser');
});

it('denies private notes to other users including administrators', function (string $role) {
    $reader = User::factory()->create(['role' => $role]);
    Livewire::actingAs($reader)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->assertNotFound();
    Http::assertNothingSent();
})->with(['admin', 'user']);

it('allows logged in readers to study public notes', function () {
    $this->note->update(['visibility' => 'public']);
    Http::fake(['api.openai.com/*' => Http::response(studyResponse(studyResult('summary')))]);
    Livewire::actingAs(User::factory()->create())->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertHasNoErrors()->assertSet('result.title', 'Belajar algoritma');
});

it('rechecks privacy and moderation on subsequent requests', function (string $change) {
    $this->note->update(['visibility' => 'public']);
    $component = Livewire::actingAs(User::factory()->create())->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->set('consent', true);
    $this->note->forceFill($change === 'private' ? ['visibility' => 'private'] : ['moderated_at' => now()])->save();
    $component->call('generate')->assertNotFound();
    Http::assertNothingSent();
})->with(['private', 'hidden']);

it('rejects oversized or empty notes without sending', function (string $content) {
    $this->note->update(['content' => $content]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertHasErrors(['content']);
    Http::assertNothingSent();
})->with([str_repeat('a', 20001), '']);

it('handles provider failures without exposing raw errors and releases its lock', function (int $status) {
    Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'secret-provider-debug']], $status)]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertHasErrors(['assistant'])->assertDontSee('secret-provider-debug')->assertSet('result', null);
    $lock = Cache::lock('study-ai:'.$this->user->id.':busy', 90);
    expect($lock->get())->toBeTrue();
    $lock->release();
})->with([401, 403, 429, 500]);

it('handles connection failures', function () {
    Http::fake(['api.openai.com/*' => Http::failedConnection()]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertHasErrors(['assistant'])->assertSee('Koneksi AI belum berhasil');
});

it('rejects incomplete refused and malformed responses', function (array $response) {
    Http::fake(['api.openai.com/*' => Http::response($response)]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertHasErrors(['assistant'])->assertSet('result', null);
})->with([
    'incomplete' => [studyResponse(studyResult('summary'), 'incomplete')],
    'refused' => [['status' => 'completed', 'output' => [['content' => [['type' => 'refusal', 'refusal' => 'No']]]]]],
    'invalid json' => [['status' => 'completed', 'output' => [['content' => [['type' => 'output_text', 'text' => 'not json']]]]]],
    'wrong questions' => [studyResponse(studyResult('quiz'))],
]);

it('escapes generated markup', function () {
    $result = studyResult('summary');
    $result['content'] = '<script>alert(1)</script>';
    Http::fake(['api.openai.com/*' => Http::response(studyResponse($result))]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')->assertDontSeeHtml('<script>alert(1)</script>');
});

it('enforces per-user limits and active request locks', function () {
    $key = 'study-ai:'.$this->user->id;
    RateLimiter::hit($key, 3600);
    config(['study-ai.hourly_limit' => 1]);
    $component = Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->set('consent', true);
    $component->call('generate')->assertHasErrors(['assistant']);
    RateLimiter::clear($key);
    $lock = Cache::lock($key.':busy', 90);
    $lock->get();
    $component->call('generate')->assertSee('Permintaan sebelumnya masih diproses');
    $lock->release();
    Http::assertNothingSent();
});

it('requires authentication', function () {
    Livewire::test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->assertUnauthorized();
    Http::assertNothingSent();
});

it('locks the source id and generated result against client tampering', function (string $property, mixed $value) {
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->set($property, $value);
})->with([
    ['noteId', 999],
    ['result', ['title' => 'Forged AI result']],
])->throws(CannotUpdateLockedPropertyException::class);

it('clears previous results when the next request fails', function () {
    Http::fake(['api.openai.com/*' => Http::sequence()->push(studyResponse(studyResult('summary')))->push([], 500)]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertSet('result.title', 'Belajar algoritma')
        ->call('generate')->assertHasErrors(['assistant'])->assertSet('result', null)->assertDontSee('Belajar algoritma');
});

it('does not display results after access is revoked while the provider is responding', function () {
    $this->note->update(['visibility' => 'public']);
    Http::fake(function () {
        $this->note->update(['visibility' => 'private']);

        return Http::response(studyResponse(studyResult('summary')));
    });
    Livewire::actingAs(User::factory()->create())->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertNotFound();
});

it('supports all Gemini study modes with a dedicated key and explicit consent', function (string $mode) {
    config(['study-ai.provider' => 'gemini', 'study-ai.gemini_key' => 'gemini-test-key']);
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode(studyResult($mode))]]]]])]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->assertSee('Google Gemini')->assertSee('materi dapat digunakan Google')->assertDontSee('gemini-test-key')
        ->set('mode', $mode)->set('consent', true)->call('generate')->assertHasNoErrors()->assertSet('result', studyResult($mode));
    Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'gemini-test-key') && ! $request->hasHeader('Authorization') && $request['store'] === false && $request['model'] === 'gemini-4-hydrogen' && ! str_contains($request['input'], $this->user->email));
    Http::assertSentCount(1);
})->with(['summary', 'explain', 'quiz']);

it('does not reuse the OpenAI key when Gemini is selected', function () {
    config(['study-ai.provider' => 'gemini', 'study-ai.gemini_key' => '']);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->assertSee('Koneksi AI belum aktif')->set('consent', true)->call('generate')->assertHasErrors(['assistant']);
    Http::assertNothingSent();
});

it('generates all modes through Groq using its own credentials', function (string $mode) {
    config(['study-ai.provider' => 'groq', 'study-ai.groq_key' => 'groq-test-key']);
    Http::fake(['api.groq.com/*' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(studyResult($mode))]]]])]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->assertSee('Groq Cloud')->assertDontSee('Google Gemini')->assertDontSee('groq-test-key')
        ->set('mode', $mode)->set('consent', true)->call('generate')->assertHasNoErrors()->assertSet('result', studyResult($mode));
    Http::assertSent(fn ($r) => $r->url() === 'https://api.groq.com/openai/v1/chat/completions' && $r->hasHeader('Authorization', 'Bearer groq-test-key') && $r['response_format']['json_schema']['strict'] === true && ! str_contains(json_encode($r->data()), $this->user->email));
    Http::assertSentCount(1);
})->with(['summary', 'explain', 'quiz']);

it('rejects truncated Groq results and does not fall back to other providers', function () {
    config(['study-ai.provider' => 'groq', 'study-ai.groq_key' => 'groq-test-key']);
    Http::fake(['api.groq.com/*' => Http::response(['choices' => [['finish_reason' => 'length', 'message' => ['content' => '{}']]]])]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->set('consent', true)->call('generate')->assertHasErrors(['assistant'])->assertSet('result', null);
    Http::assertSentCount(1);
});

it('requires the Groq key rather than reusing other keys', function () {
    config(['study-ai.provider' => 'groq', 'study-ai.groq_key' => '']);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->set('consent', true)->call('generate')->assertHasErrors(['assistant']);
    Http::assertNothingSent();
});

it('constrains provider question counts to the selected mode', function (string $mode) {
    config(['study-ai.provider' => 'groq', 'study-ai.groq_key' => 'groq-test-key']);
    Http::fake(['api.groq.com/*' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(studyResult($mode))]]]])]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->set('mode', $mode)->set('consent', true)->call('generate')->assertHasNoErrors();
    Http::assertSent(fn ($r) => $r['response_format']['json_schema']['schema']['properties']['questions']['maxItems'] === ($mode === 'quiz' ? 5 : 0) && $r['response_format']['json_schema']['schema']['properties']['content']['minLength'] === 1);
})->with(['summary', 'explain', 'quiz']);

it('asks Groq to summarize concisely rather than copy the source', function () {
    config(['study-ai.provider' => 'groq', 'study-ai.groq_key' => 'groq-test-key']);
    Http::fake(['api.groq.com/*' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(studyResult('summary'))]]]])]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])->set('consent', true)->call('generate')->assertHasNoErrors();
    Http::assertSent(fn ($r) => str_contains($r['messages'][0]['content'], 'maksimal 180 kata') && str_contains($r['messages'][0]['content'], 'kalimat baru'));
});

it('clears old results when the study mode changes', function () {
    Http::fake(['api.openai.com/*' => Http::response(studyResponse(studyResult('summary')))]);
    Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('consent', true)->call('generate')->assertSet('result.title', 'Belajar algoritma')
        ->set('mode', 'quiz')->assertSet('result', null)->assertDontSee('Belajar algoritma');
    Http::assertSentCount(1);
});

it('shows quiz questions before any generated source recap', function () {
    $result = studyResult('quiz');
    $result['content'] = 'Recap panjang dari penyedia';
    Http::fake(['api.openai.com/*' => Http::response(studyResponse($result))]);
    $component = Livewire::actingAs($this->user)->test(NoteStudyAssistant::class, ['noteId' => $this->note->id])
        ->set('mode', 'quiz')->set('consent', true)->call('generate')->assertHasNoErrors()->assertDontSee('Recap panjang dari penyedia');
    foreach (range(1, 5) as $number) {
        $component->assertSee('Soal '.$number);
    }
});
