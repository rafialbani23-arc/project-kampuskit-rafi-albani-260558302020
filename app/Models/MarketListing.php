<?php

namespace App\Models;

use App\Models\Concerns\ModeratedContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description', 'category', 'price', 'status', 'contact_type', 'contact_value', 'allow_contact'])]
class MarketListing extends Model
{
    use ModeratedContent;

    public const CATEGORIES = ['books' => 'Buku', 'electronics' => 'Elektronik', 'furniture' => 'Perabot kos', 'clothing' => 'Pakaian', 'other' => 'Lainnya'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'allow_contact' => 'boolean'];
    }
}
