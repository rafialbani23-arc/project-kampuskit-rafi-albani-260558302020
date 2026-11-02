<?php

use App\Http\Controllers\CampusPageController;
use App\Http\Controllers\MarketImageController;
use App\Support\Campus\Modules;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    foreach (Modules::ALL as $key => $definition) {
        Route::get($definition[1], CampusPageController::class)->defaults('module', $key)->name($definition[2]);
    }
});

Route::get('/marketplace/images/{listing}', MarketImageController::class)->whereNumber('listing')->middleware('auth')->name('campus.market-image');
