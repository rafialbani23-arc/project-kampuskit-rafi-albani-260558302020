<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateTaskRequest extends TaskRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('task'));

        return true;
    }
}
