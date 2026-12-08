<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reason'])]
class ReviewRequest extends Model
{
    public const KINDS = ['academic_correction' => 'Koreksi data akademik', 'content_report' => 'Laporan konten'];

    public const STATUSES = ['pending' => 'Menunggu tinjauan', 'resolved' => 'Selesai ditinjau', 'rejected' => 'Ditolak'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
