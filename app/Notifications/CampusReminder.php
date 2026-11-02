<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Ramsey\Uuid\Uuid;

class CampusReminder extends Notification
{
    public function __construct(public array $payload, string $identity)
    {
        $this->id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'kampuskit:campus-reminder:v1:'.$identity)->toString();
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->payload;
    }
}
