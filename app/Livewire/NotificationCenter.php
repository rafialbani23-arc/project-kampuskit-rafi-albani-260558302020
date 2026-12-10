<?php

namespace App\Livewire;

use App\Http\Controllers\NotificationController;
use App\Support\Livewire\PageSeed;
use App\Support\Livewire\ResourceActions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class NotificationCenter extends Component
{
    use WithPagination;

    #[Url(except: 'all')]
    public mixed $filter = 'all';

    public string $feedback = '';

    protected ?array $initialData = null;

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
    }

    public function mount(): void
    {
        $this->initialData = PageSeed::take('notifications');
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function chooseFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['all', 'unread']), 422);
        $this->filter = $filter;
        $this->resetPage();
    }

    public function markRead(string $id): void
    {
        app(ResourceActions::class)->readNotification($id);
        $this->feedback = 'Notifikasi ditandai sudah dibaca.';
        $this->dispatch('notification-read-confirmed', count: auth()->user()->unreadNotifications()->count(), id: $id);
    }

    public function markAllRead(): void
    {
        app(ResourceActions::class)->readNotification(null);
        $this->feedback = 'Semua notifikasi ditandai sudah dibaca.';
        $this->dispatch('notification-read-confirmed', count: auth()->user()->unreadNotifications()->count(), id: null);
    }

    private function pageData(mixed $filter): array
    {
        $request = Request::create('/', 'GET', ['filter' => $filter]);
        $request->setUserResolver(fn () => auth()->user());

        return app(NotificationController::class)->index($request)->getData();
    }

    public function render()
    {
        $this->resetValidation();
        try {
            $data = $this->initialData ?? $this->pageData($this->filter);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->errors());
            $data = $this->pageData('all');
        }
        $this->initialData = null;
        $data['notificationUnreadCount'] = auth()->user()->unreadNotifications()->count();
        $data['notifications']->appends(['filter' => $data['filter']]);

        return view('livewire.notification-center', $data);
    }
}
