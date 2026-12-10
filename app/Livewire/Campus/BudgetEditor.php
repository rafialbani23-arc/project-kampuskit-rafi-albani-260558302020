<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\EditsOnSeparatePage;

class BudgetEditor extends Budget
{
    use EditsOnSeparatePage;

    protected const EDITOR_PARTIAL = 'campus.forms.budget';

    protected const RETURN_ROUTE = 'campus.budget';
}
