<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

/*
| Admin area: login required, and a temporary password must be changed first.
*/
Route::middleware(['auth', 'password.changed'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::inertia('/', 'admin/calendar')->name('calendar');
    });

require __DIR__.'/settings.php';
