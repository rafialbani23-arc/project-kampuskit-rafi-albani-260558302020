<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'type', 'category', 'amount', 'occurred_on'])]
class BudgetTransaction extends Model
{
    public const CATEGORIES = ['makan' => 'Makan', 'kos' => 'Kos', 'transport' => 'Transportasi', 'kuliah' => 'Kuliah', 'pemasukan' => 'Pemasukan', 'lainnya' => 'Lainnya'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'occurred_on' => 'date'];
    }
}
