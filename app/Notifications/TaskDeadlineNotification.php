<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Notifications\Notification;
use Ramsey\Uuid\Uuid;

class TaskDeadlineNotification extends Notification
{
    public function __construct(
        public readonly Task $task,
        public readonly string $category,
        public readonly string $notificationDate,
    ) {
        $this->id = Uuid::uuid5(Uuid::NAMESPACE_URL, implode(':', [
            'kampuskit:task-deadline:v1', $task->user_id, $task->id, $category, $notificationDate,
        ]))->toString();
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $title = match ($this->category) {
            'tomorrow' => 'Deadline tugas besok',
            'today' => 'Deadline tugas hari ini',
            'overdue' => 'Deadline tugas terlewat',
        };
        $deadline = $this->task->deadline->format('d/m/Y');
        $message = match ($this->category) {
            'tomorrow' => 'Tugas “'.$this->task->title.'” memiliki deadline besok, '.$deadline.'.',
            'today' => 'Tugas “'.$this->task->title.'” memiliki deadline hari ini, '.$deadline.'.',
            'overdue' => 'Tugas “'.$this->task->title.'” belum selesai dan telah melewati deadline '.$deadline.'.',
        };

        return [
            'task_id' => $this->task->id,
            'category' => $this->category,
            'title' => $title,
            'message' => $message,
            'deadline' => $this->task->deadline->toDateString(),
            'notification_date' => $this->notificationDate,
        ];
    }
}
