<?php

namespace App\Livewire\Campus;

use App\Models\CampusPreference;
use App\Services\SyncCampusReminders;

class Reminders extends CampusComponent
{
    public array $form = ['schedule_notifications' => false, 'minutes_before' => 15];

    public function mount(): void
    {
        $p = CampusPreference::forUser(auth()->id());
        $this->form = ['schedule_notifications' => (bool) $p->schedule_notifications, 'minutes_before' => $p->minutes_before ?? 15];
    }

    public function save(): void
    {
        $data = $this->formData(['schedule_notifications' => 'required|boolean', 'minutes_before' => 'required|integer|in:5,10,15,30,60']);
        $p = CampusPreference::where('user_id', auth()->id())->first();
        if ($p) {
            $p->update($data);
        } else {
            $this->createOwned(CampusPreference::class, $data);
        }$this->message = 'Preferensi pengingat disimpan.';
    }

    public function sync(): void
    {
        app(SyncCampusReminders::class)->forUser(auth()->user());
        $this->message = 'Pengingat diperiksa. Lihat Notification Center.';
    }

    public function render()
    {
        return view('campus.reminders', ['schedules' => auth()->user()->schedules()->ordered()->get()]);
    }
}
