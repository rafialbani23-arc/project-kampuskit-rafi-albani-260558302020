<?php

namespace App\Http\Controllers;

use App\Support\Campus\Modules;

class CampusPageController extends Controller
{
    public function __invoke(string $module)
    {
        abort_unless(isset(Modules::ALL[$module]), 404);
        if (! Modules::ready($module)) {
            return response()->view('campus.pending', [], 503);
        }

        return view('campus.page', ['definition' => Modules::ALL[$module]]);
    }
}
