<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Support\Facades\Gate;

class StoreTaskRequest extends TaskRequest
{
    public function authorize(): bool
    {
        Gate::authorize('create', Task::class);

        return true;
    }
}
