<?php

use App\Http\Middleware\EnsureLocalEnvironment;
use Illuminate\Support\Facades\Route;

Route::view('/_dev/livewire', 'dev.livewire')
    ->middleware([EnsureLocalEnvironment::class, 'auth'])->name('dev.livewire');
