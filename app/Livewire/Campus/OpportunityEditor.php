<?php

namespace App\Livewire\Campus;

use App\Livewire\Campus\Concerns\EditsOnSeparatePage;

class OpportunityEditor extends Opportunities
{
    use EditsOnSeparatePage;

    protected const EDITOR_PARTIAL = 'campus.forms.discovery';

    protected const RETURN_ROUTE = 'campus.opportunities';
}
