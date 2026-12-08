<?php

use App\Http\Controllers\AcademicCourseController;
use App\Http\Controllers\AcademicSemesterController;
use App\Http\Controllers\AcademicTargetController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NoteRatingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskStatusController;
use App\Http\Middleware\SyncDeadlineNotifications;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::redirect('/admin/login', '/login')->name('admin.login');
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])->name('admin.login.store');
});

Route::middleware(['auth', SyncDeadlineNotifications::class])->group(function () {
    Route::patch('/tasks/{task}/status', TaskStatusController::class)->name('tasks.status');
    Route::resource('tasks', TaskController::class);
    Route::resource('schedules', ScheduleController::class);
    Route::resource('notes', NoteController::class);
    Route::scopeBindings()->group(function () {
        Route::resource('notes.ratings', NoteRatingController::class)->only(['store', 'update', 'destroy']);
    });
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->whereUuid('notification')->name('notifications.read');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware('auth')->prefix('academic')->name('academic.')->scopeBindings()->group(function () {
    Route::get('simulator', [AcademicTargetController::class, 'index'])->name('simulator');
    Route::post('simulations/cumulative', [AcademicTargetController::class, 'cumulative'])->name('simulations.cumulative');
    Route::post('semesters/{semester}/simulate-target', [AcademicTargetController::class, 'semester'])->name('semesters.simulate-target');
    Route::resource('semesters', AcademicSemesterController::class)->parameters(['semesters' => 'semester']);
    Route::resource('semesters.courses', AcademicCourseController::class)->parameters(['semesters' => 'semester', 'courses' => 'course']);
});

if (app()->environment('local')) {
    require __DIR__.'/local.php';
}

require __DIR__.'/campus.php';

Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', App\Http\Controllers\Admin\DashboardController::class)->name('dashboard');
});

require __DIR__.'/admin.php';

require __DIR__.'/security.php';

require __DIR__.'/reviews.php';
