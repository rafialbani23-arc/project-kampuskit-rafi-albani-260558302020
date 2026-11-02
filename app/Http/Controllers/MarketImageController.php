<?php

namespace App\Http\Controllers;

use App\Models\MarketListing;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MarketImageController extends Controller
{
    public function __invoke(string $listing)
    {
        abort_unless(Schema::hasTable('market_listings'), 503);
        $listing = MarketListing::findOrFail($listing);
        abort_unless($listing->image_path && Storage::disk('local')->exists($listing->image_path), 404);

        return Storage::disk('local')->response($listing->image_path, null, ['Content-Security-Policy' => "default-src 'none'", 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300']);
    }
}
