<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\CreatesOnSeparatePage;
use Illuminate\Support\Facades\Gate;

class HotlineCreate extends Hotline
{
    use CreatesOnSeparatePage;

    public function boot(): void
    {
        parent::boot();
        Gate::authorize('access-admin');
    }

    protected const EDITOR_PARTIAL = 'campus.forms.hotline';

    protected const RETURN_ROUTE = 'campus.hotline';
}
