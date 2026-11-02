<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateScheduleRequest extends ScheduleRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('schedule'));

        return true;
    }
}
