<?php

namespace App\Http\Middleware;

use App\Services\SyncTaskDeadlineNotifications;
use Closure;
use Illuminate\Http\Request;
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

        }

        return $next($request);
    }
}
