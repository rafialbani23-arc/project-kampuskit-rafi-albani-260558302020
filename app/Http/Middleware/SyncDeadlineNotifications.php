<?php

namespace App\Http\Middleware;

use App\Services\SyncTaskDeadlineNotifications;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SyncDeadlineNotifications
{
    public function __construct(private readonly SyncTaskDeadlineNotifications $sync) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->expectsJson()
            && $request->routeIs('dashboard', 'tasks.index', 'schedules.index', 'notifications.index', 'notes.index', 'notes.create', 'notes.show', 'notes.edit')) {
            $user = $request->user();
            $this->sync->forUser($user);

            View::share('notificationUnreadCount', $user->unreadNotifications()->count());
            View::share('notificationPreview', $user->notifications()->latest()->orderByDesc('id')->limit(3)->get());
        }

        return $next($request);
    }
}
