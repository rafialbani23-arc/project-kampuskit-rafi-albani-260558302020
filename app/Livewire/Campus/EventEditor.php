<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\EditsOnSeparatePage;

class EventEditor extends Events
{
    use EditsOnSeparatePage;

    protected const EDITOR_PARTIAL = 'campus.forms.discovery';

    protected const RETURN_ROUTE = 'campus.events';
}
