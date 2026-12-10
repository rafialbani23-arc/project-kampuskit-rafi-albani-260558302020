<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\CreatesOnSeparatePage;

class EventCreate extends Events
{
    use CreatesOnSeparatePage;

    protected const EDITOR_PARTIAL = 'campus.forms.discovery';

    protected const RETURN_ROUTE = 'campus.events';
}
