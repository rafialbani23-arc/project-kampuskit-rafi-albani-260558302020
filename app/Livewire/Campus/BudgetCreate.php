<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\CreatesOnSeparatePage;

class BudgetCreate extends Budget
{
    use CreatesOnSeparatePage;

    protected const EDITOR_PARTIAL = 'campus.forms.budget';

    protected const RETURN_ROUTE = 'campus.budget';
}
