<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\CreatesOnSeparatePage;

class ForumCreate extends Forum
{
    use CreatesOnSeparatePage;

    protected const EDITOR_PARTIAL = 'campus.forms.forum';

    protected const RETURN_ROUTE = 'campus.forum';
}
