<?php

namespace App\Http\Controllers;

use App\Services\TaskStatistics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, TaskStatistics $statistics): View
    {
        return view('dashboard', [
            'taskStatistics' => $statistics->forUser($request->user()),
            'recentTasks' => $request->user()->tasks()->latest()->orderByDesc('id')->limit(3)->get(),
        ]);
    }
}
