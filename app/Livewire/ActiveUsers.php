<?php

namespace App\Livewire;

use App\Services\ActiveWorkspaceUsers;
use Livewire\Component;

class ActiveUsers extends Component
{
    public function render()
    {
        abort_unless(auth()->check(), 401);

        return view('livewire.active-users', ['presence' => app(ActiveWorkspaceUsers::class)->forViewer(auth()->user())]);
    }
}
