<?php

namespace App\Livewire\Campus;

class MarketplaceForm extends Marketplace
{
    public function mount(?int $listingId = null): void
    {
        if ($listingId !== null) {
            $this->edit($listingId);
        }
    }

    public function save(): void
    {
        parent::save();
        session()->flash('status', 'Listing berhasil disimpan.');
        $this->redirectRoute('campus.marketplace');
    }

    public function render()
    {
        return view('campus.marketplace-form');
    }
}
