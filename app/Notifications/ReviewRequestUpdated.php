<?php

namespace App\Notifications;

use App\Models\ReviewRequest;
use Illuminate\Notifications\Notification;

class ReviewRequestUpdated extends Notification
{
    public function __construct(public ReviewRequest $review) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['campus_kind' => 'review', 'review_id' => $this->review->id, 'title' => 'Tanggapan pengajuanmu', 'message' => ReviewRequest::KINDS[$this->review->kind].' #'.$this->review->id.' — '.ReviewRequest::STATUSES[$this->review->status].'. Buka pengajuan untuk membaca tanggapan admin.'];
    }
}
