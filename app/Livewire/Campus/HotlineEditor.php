<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\EditsOnSeparatePage;

class HotlineEditor extends Hotline
{
    use EditsOnSeparatePage;

    protected const EDITOR_PARTIAL = 'campus.forms.hotline';

    protected const RETURN_ROUTE = 'campus.hotline';
}
