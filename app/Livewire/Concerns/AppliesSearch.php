<?php

namespace App\Livewire\Concerns;

/** Explicit submission resets pagination after Livewire flushes pending search input. */
trait AppliesSearch
{
    public function applySearch(): void
    {
        $this->resetPage();
    }
}
