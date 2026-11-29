<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin,manager,receptionist'])->group(function () {
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
});

Route::middleware(['auth', 'role:admin,manager,housekeeper'])->group(function () {
    Route::get('/housekeeping', [RoomController::class, 'housekeeping'])->name('rooms.housekeeping');
});

Route::middleware(['auth', 'role:admin,manager,maintenance'])->group(function () {
    Route::get('/maintenance', [RoomController::class, 'maintenance'])->name('rooms.maintenance');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/test', function () {
        return 'You are an administrator.';
    });
});

require __DIR__.'/auth.php';
