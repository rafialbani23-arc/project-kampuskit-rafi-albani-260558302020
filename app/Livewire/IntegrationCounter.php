<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IntegrationCounter extends Component
{
    #[Locked]
    public int $count = 0;

    public function boot(): void
    {
        // Also enforced during hydration/update requests and if local route caches are reused.
        abort_unless(app()->environment('local') && auth()->check(), 404);
    }

    public function increment(): void
    {
        $this->count++;
    }

    public function render(): View
    {
        return view('livewire.integration-counter');
    }
}
