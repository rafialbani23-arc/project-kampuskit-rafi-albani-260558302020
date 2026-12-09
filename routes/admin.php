<?php

use App\Http\Controllers\Admin\AcademicRecordController;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\StudentAcademicController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/audit', AuditController::class)->name('audit.index');
    Route::get('/moderation', [ModerationController::class, 'index'])->name('moderation.index');
    Route::delete('/moderation/{type}/{record}', [ModerationController::class, 'destroy'])->whereNumber('record')->middleware('throttle:content-moderation')->name('moderation.destroy');
    Route::put('/moderation/{type}/{record}/restore', [ModerationController::class, 'restore'])->whereNumber('record')->middleware('throttle:content-moderation')->name('moderation.restore');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->middleware('throttle:account-security')->name('users.update');
});

Route::middleware(['auth', 'can:manage-academics'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/students', [StudentAcademicController::class, 'index'])->name('students.index');
    Route::get('/students/{student}', [StudentAcademicController::class, 'show'])->name('students.show');
    Route::prefix('/students/{student}/semesters')->name('students.semesters.')->controller(AcademicRecordController::class)->group(function () {
        Route::get('/create', 'createSemester')->name('create');
        Route::post('/', 'storeSemester')->name('store');
        Route::get('/{semester}', 'showSemester')->name('show');
        Route::get('/{semester}/edit', 'editSemester')->name('edit');
        Route::put('/{semester}', 'updateSemester')->name('update');
        Route::delete('/{semester}', 'deleteSemester')->name('destroy');
        Route::get('/{semester}/courses/create', 'createCourse')->name('courses.create');
        Route::post('/{semester}/courses', 'storeCourse')->name('courses.store');
        Route::get('/{semester}/courses/{course}/edit', 'editCourse')->name('courses.edit');
        Route::put('/{semester}/courses/{course}', 'updateCourse')->name('courses.update');
        Route::delete('/{semester}/courses/{course}', 'deleteCourse')->name('courses.destroy');
    });
    Route::resource('assignments', AssignmentController::class)->except('show');
});
