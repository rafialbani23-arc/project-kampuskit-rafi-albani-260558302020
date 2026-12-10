<?php

namespace App\Http\Requests;

use App\Models\Schedule;
use Illuminate\Support\Facades\Gate;

class StoreScheduleRequest extends ScheduleRequest
{
    public function authorize(): bool
    {
        Gate::authorize('create', Schedule::class);

        return true;
    }
}
