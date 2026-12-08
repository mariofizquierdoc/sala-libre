<?php

use App\Http\Controllers\Admin\BookingApiController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\PublicEventController;
use App\Http\Controllers\PublicCalendarController;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicCalendarController::class)->name('home');

// Public, read-only event feed for the calendar.
Route::get('api/eventos', [PublicEventController::class, 'index'])
    ->middleware('throttle:120,1')
    ->name('api.events');

/*
| Signed-in area: login required, and a temporary password must be changed first.
| Every role uses the calendar; rooms and users are for administrators only.
*/
Route::middleware(['auth', 'password.changed'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', CalendarController::class)->name('calendar');

        // JSON endpoints used by the admin calendar (session auth + CSRF).
        Route::controller(BookingApiController::class)
            ->prefix('api/reservas')
            ->name('api.bookings.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('{booking}', 'show')->name('show');
                Route::patch('{booking}', 'update')->name('update');
                Route::delete('{booking}', 'destroy')->name('destroy');
            });

        Route::controller(RoomController::class)
            ->middleware('can:admin')
            ->prefix('salas')
            ->name('rooms.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('crear', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{room}/editar', 'edit')->name('edit');
                Route::put('{room}', 'update')->name('update');
                Route::delete('{room}', 'destroy')->name('destroy');
                Route::post('{room}/restaurar', 'restore')->name('restore')->withTrashed();
            });

        Route::controller(UserController::class)
            ->middleware('can:admin')
            ->prefix('usuarios')
            ->name('users.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('crear', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{user}/editar', 'edit')->name('edit');
                Route::put('{user}', 'update')->name('update');
                Route::patch('{user}/estado', 'updateStatus')->name('status');
            });

        // v1 called this page "Administradores".
        Route::redirect('administradores', '/admin/usuarios');
    });

require __DIR__.'/settings.php';
