<?php

use App\Http\Controllers\EventAttendeeController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/events')->name('home');

Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/data', [EventController::class, 'data'])->name('events.data');
Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');

Route::get('events-visual-1', [EventController::class, 'visual1'])->name('events.visual1');
Route::get('events-visual-2', [EventController::class, 'visual2'])->name('events.visual2');

Route::post('events/{event}/attendees', [EventAttendeeController::class, 'store'])->name('events.attendees.store');
Route::get('events/{event}/attendees/count', [EventAttendeeController::class, 'index'])->name('events.attendees.index');

Route::inertia('dashboard', 'Dashboard')->name('dashboard');

require __DIR__.'/settings.php';
