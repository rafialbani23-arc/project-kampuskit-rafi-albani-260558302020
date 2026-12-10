<?php

use App\Http\Controllers\CampusPageController;
use App\Http\Controllers\CampusRecordCreateController;
use App\Http\Controllers\CampusRecordEditController;
use App\Http\Controllers\MarketImageController;
use App\Http\Controllers\MarketplaceFormController;
use App\Support\Campus\CreatePages;
use App\Support\Campus\EditPages;
use App\Support\Campus\Modules;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    foreach (CreatePages::ALL as $module => $page) {
        Route::get($page[0], CampusRecordCreateController::class)->defaults('module', $module)->name('campus.'.$module.'.create');
    }
    foreach (EditPages::ALL as $module => $page) {
        Route::get($page[0], CampusRecordEditController::class)->whereNumber('record')->defaults('module', $module)->name('campus.'.$module.'.edit');
    }
    Route::get('/marketplace/create', MarketplaceFormController::class)->name('campus.marketplace.create');
    Route::get('/marketplace/{listing}/edit', MarketplaceFormController::class)->whereNumber('listing')->name('campus.marketplace.edit');
    foreach (Modules::ALL as $key => $definition) {
        Route::get($definition[1], CampusPageController::class)->defaults('module', $key)->name($definition[2]);
    }
});

Route::get('/marketplace/images/{listing}', MarketImageController::class)->whereNumber('listing')->middleware('auth')->name('campus.market-image');
