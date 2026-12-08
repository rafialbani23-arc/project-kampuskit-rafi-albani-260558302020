<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'deadline' => $this->deadline?->toDateString(),
            'priority' => $this->priority,
            'status' => $this->status,
            'is_official' => (bool) $this->is_official,
            'show_url' => route('tasks.show', $this->resource),
            'edit_url' => route('tasks.edit', $this->resource),
            'destroy_url' => route('tasks.destroy', $this->resource),
            'status_url' => route('tasks.status', $this->resource),
        ];
    }
}
