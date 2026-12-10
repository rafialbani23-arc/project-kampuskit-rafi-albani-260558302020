<?php

namespace App\Http\Controllers;

use App\Support\Campus\CreatePages;
use App\Support\Campus\Modules;
use Illuminate\Support\Facades\Gate;

class CampusRecordCreateController extends Controller
{
    public function __invoke(string $module)
    {
        abort_unless(isset(CreatePages::ALL[$module]), 404);
        if (in_array($module, ['opportunities', 'events', 'hotline'], true)) {
            Gate::authorize('access-admin');
        }
        if (! Modules::ready($module)) {
            return response()->view('campus.pending', [], 503);
        }

        return view('campus.record-create', ['definition' => CreatePages::ALL[$module]]);
    }
}
