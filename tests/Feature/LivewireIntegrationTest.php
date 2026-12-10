<?php

use App\Livewire\IntegrationCounter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function registerLocalLivewireDemo(): void
{
    app()['env'] = 'local';
    Route::middleware('web')->group(base_path('routes/local.php'));
    Route::getRoutes()->refreshNameLookups();
}

it('keeps the demo route unavailable outside local environments', function ($environment) {
    app()['env'] = $environment;
    $this->get('/_dev/livewire')->assertNotFound();
})->with(['testing', 'production', 'staging']);

it('requires authentication locally and loads only the Livewire entry with manual config', function () {
    registerLocalLivewireDemo();
    $this->get(route('dev.livewire'))->assertRedirect(route('login'));
    $response = $this->actingAs(User::factory()->create())->get(route('dev.livewire'))->assertOk();
    $response->assertSeeLivewire(IntegrationCounter::class)->assertSee('Livewire Integration Check')
        ->assertSee('window.livewireScriptConfig', false)->assertSee(Vite::asset('resources/js/livewire-demo.js'), false)
        ->assertDontSee(Vite::asset('resources/js/app.js'), false);
    expect(config('livewire.inject_assets'))->toBeFalse();
});

it('increments the locked counter with no database mutation', function () {
    registerLocalLivewireDemo();
    $user = User::factory()->create();
    $before = DB::table('users')->get()->toJson();
    DB::enableQueryLog();
    Livewire::actingAs($user)->test(IntegrationCounter::class)->assertSet('count', 0)
        ->call('increment')->assertSet('count', 1)->call('increment')->assertSet('count', 2);
    $mutations = collect(DB::getQueryLog())->pluck('query')->filter(fn ($sql) => preg_match('/^\s*(insert|update|delete|replace|create|alter|drop)\b/i', $sql));
    DB::disableQueryLog();
    expect($mutations)->toHaveCount(0);
    expect(DB::table('users')->get()->toJson())->toBe($before);
});

it('blocks component hydration outside local even after an initial local render', function () {
    registerLocalLivewireDemo();
    $component = Livewire::actingAs(User::factory()->create())->test(IntegrationCounter::class)->assertSet('count', 0);
    app()['env'] = 'production';
    $component->call('increment')->assertStatus(404);
    $this->get('/_dev/livewire')->assertNotFound();
});

it('blocks direct guest component rendering', function () {
    registerLocalLivewireDemo();
    Livewire::test(IntegrationCounter::class)->assertStatus(404);
});

it('keeps guests on standalone Alpine and dashboard presence on one Livewire Alpine bundle', function () {
    foreach (['/login', '/register'] as $path) {
        $this->get($path)->assertOk()->assertSee(Vite::asset('resources/js/app.js'), false)
            ->assertDontSee('window.livewireScriptConfig', false)->assertDontSee(Vite::asset('resources/js/livewire-demo.js'), false);
    }
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
        ->assertSee(Vite::asset('resources/js/livewire-demo.js'), false)->assertSee('window.livewireScriptConfig', false)->assertDontSee(Vite::asset('resources/js/app.js'), false);
});

it('retains CSRF protection on Livewire update requests', function () {
    registerLocalLivewireDemo();
    $this->actingAs(User::factory()->create())->withHeader('X-Livewire', 'true')
        ->postJson(app('livewire')->getUpdateUri(), ['components' => []])->assertStatus(419);
});

it('rejects client tampering with the locked counter property', function () {
    registerLocalLivewireDemo();
    Livewire::actingAs(User::factory()->create())->test(IntegrationCounter::class)->set('count', 999);
})->throws(CannotUpdateLockedPropertyException::class);

it('rejects updates after the authenticated session is lost', function () {
    registerLocalLivewireDemo();
    $component = Livewire::actingAs(User::factory()->create())->test(IntegrationCounter::class);
    auth()->logout();
    $component->call('increment')->assertStatus(404);
});
