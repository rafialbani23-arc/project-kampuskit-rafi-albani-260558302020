<?php

namespace App\Providers;

use App\Models\CampusEvent;
use App\Models\EmergencyContact;
use App\Models\Opportunity;
use App\Support\SchemaReadiness;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();
        $this->app->scoped(SchemaReadiness::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('account-security', fn ($request) => Limit::perMinute(5)->by(($request->user()?->id ?? $request->ip()).':'.$request->route()?->getName()));
        RateLimiter::for('account-mail', fn ($request) => Limit::perMinute(3)->by(($request->user()?->id ?? $request->ip()).':'.$request->route()?->getName()));
        RateLimiter::for('review-submissions', fn ($request) => Limit::perMinute(6)->by((string) $request->user()->id));
        RateLimiter::for('review-responses', fn ($request) => Limit::perMinute(20)->by((string) $request->user()->id));
        RateLimiter::for('content-moderation', fn ($request) => Limit::perMinute(30)->by((string) $request->user()->id));
        View::composer('components.dashboard.topbar', function ($view) {
            $user = auth()->user();
            $view->with('notificationUnreadCount', $user ? $user->unreadNotifications()->count() : 0);
            $view->with('notificationPreview', $user ? $user->notifications()->latest()->orderByDesc('id')->limit(3)->get() : collect());
        });
        Gate::define('access-admin', fn ($user) => $user->isAdmin());
        Gate::define('manage-academics', fn ($user) => $user->managesAcademics());
        Gate::define('manage-campus-record', function ($user, $record) {
            if ($record instanceof Opportunity || $record instanceof CampusEvent) {
                return $user->isAdmin() ? Response::allow() : Response::denyAsNotFound();
            }
            if ($record instanceof EmergencyContact && $record->visibility === 'public') {
                return $user->isAdmin() ? Response::allow() : Response::denyAsNotFound();
            }

            return $record->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
        });
    }
}
