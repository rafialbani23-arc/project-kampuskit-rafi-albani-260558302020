<?php

namespace App\Http\Controllers;

use App\Models\MarketListing;
use Illuminate\Support\Facades\Gate;

class MarketplaceFormController extends Controller
{
    public function __invoke(?int $listing = null)
    {
        if ($listing !== null) {
            $record = MarketListing::where('user_id', auth()->id())->findOrFail($listing);
            Gate::authorize('manage-campus-record', $record);
        }

        return view('campus.marketplace-editor', ['listingId' => $listing]);
    }
}
