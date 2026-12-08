<?php

use App\Http\Controllers\Admin\AdminUserController;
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

        Route::controller(AdminUserController::class)
            ->prefix('administradores')
            ->name('admins.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('crear', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{user}/editar', 'edit')->name('edit');
                Route::put('{user}', 'update')->name('update');
                Route::patch('{user}/estado', 'updateStatus')->name('status');
            });
    });

require __DIR__.'/settings.php';
