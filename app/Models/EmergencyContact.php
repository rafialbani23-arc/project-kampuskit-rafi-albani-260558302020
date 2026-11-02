<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'category', 'phone', 'visibility', 'notes', 'source_url'])]
class EmergencyContact extends Model
{
    public const CATEGORIES = ['campus' => 'Kampus', 'medical' => 'Kesehatan', 'security' => 'Keamanan', 'personal' => 'Pribadi', 'other' => 'Lainnya'];

    public function dialNumber(): string
    {
        return preg_replace('/[^0-9+]/', '', $this->phone);
    }
}
