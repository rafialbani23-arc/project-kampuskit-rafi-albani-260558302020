<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\EditsOnSeparatePage;

class ForumEditor extends Forum
{
    use EditsOnSeparatePage;

    protected const EDITOR_PARTIAL = 'campus.forms.forum';

    protected const RETURN_ROUTE = 'campus.forum';
}
