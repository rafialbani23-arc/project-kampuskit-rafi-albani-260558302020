<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScheduleRequest;
use App\Http\Requests\UpdateScheduleRequest;
use App\Models\Schedule;
use App\ViewModels\WeeklyScheduleOverview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request, WeeklyScheduleOverview $overview): View
    {
        Gate::authorize('viewAny', Schedule::class);

        $schedules = $request->user()->schedules()->ordered()->get();

        return view('schedules.index', ['schedules' => $schedules] + $overview->data($schedules));
    }

    public function create(): View
    {
        Gate::authorize('create', Schedule::class);

        return view('schedules.create', ['schedule' => new Schedule]);
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $schedule = $request->user()->schedules()->create($request->validated());

        return to_route('schedules.show', $schedule)->with('status', 'Jadwal kuliah berhasil dibuat.');
    }

    public function show(Schedule $schedule): View
    {
        Gate::authorize('view', $schedule);

        return view('schedules.show', compact('schedule'));
    }

    public function edit(Schedule $schedule): View
    {
        Gate::authorize('update', $schedule);

        return view('schedules.edit', compact('schedule'));
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $schedule->update($request->validated());

        return to_route('schedules.show', $schedule)->with('status', 'Jadwal kuliah berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        Gate::authorize('delete', $schedule);
        $schedule->delete();

        return to_route('schedules.index')->with('status', 'Jadwal kuliah berhasil dihapus.');
    }
}
