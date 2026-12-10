<?php

namespace App\Http\Controllers;

use App\Services\DashboardAgenda;
use App\Services\TaskStatistics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TaskStatistics $statistics, DashboardAgenda $agenda): View
    {
        return view('dashboard', [
            'taskStatistics' => $statistics->forUser($request->user()),
        ] + $agenda->forUser($request->user()));
    }
}
