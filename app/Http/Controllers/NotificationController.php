<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'filter' => ['nullable', 'string', Rule::in(['all', 'unread'])],
        ], [
            'filter.string' => 'Filter notifikasi harus berupa teks.',
            'filter.in' => 'Filter notifikasi harus semua atau belum dibaca.',
        ]);
        $filter = $data['filter'] ?? 'all';
        $query = $request->user()->notifications()->latest()->orderByDesc('id');
        if ($filter === 'unread') {
            $query->unread();
        }
        $notifications = $query->paginate(20)->withQueryString();
        $taskIds = $notifications->getCollection()->pluck('data.task_id')->filter(fn ($id): bool => is_int($id))->all();
        $linkedTasks = $request->user()->tasks()->whereIn('id', $taskIds)->get(['id', 'title', 'status'])->keyBy('id');

        return view('notifications.index', compact('notifications', 'linkedTasks', 'filter'));
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        // Resolve through the current recipient, never through an unscoped notification ID.
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return to_route('notifications.index')->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return to_route('notifications.index')->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
