<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\GuestPortalController;
use App\Http\Controllers\GuestRequestController;
use App\Http\Controllers\HousekeepingController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(auth()->user()->isGuest() ? 'guest.portal' : 'dashboard');
})->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin,manager,receptionist'])->group(function () {
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');

    Route::resource('guests', GuestController::class);

    Route::resource('reservations', ReservationController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/reservations/{reservation}/check-in', [ReservationController::class, 'checkIn'])->name('reservations.check-in');
    Route::post('/reservations/{reservation}/check-out', [ReservationController::class, 'checkOut'])->name('reservations.check-out');
    Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');

    Route::resource('invoices', InvoiceController::class)->only(['index', 'show']);
    Route::resource('guest-requests', GuestRequestController::class)->only(['index', 'update']);
    Route::get('/invoices/{invoice}/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');
});

Route::middleware(['auth', 'role:admin,manager,receptionist,housekeeper'])->group(function () {
    Route::get('/housekeeping-tasks/create', [HousekeepingController::class, 'create'])->name('housekeeping-tasks.create');
    Route::post('/housekeeping-tasks', [HousekeepingController::class, 'store'])->name('housekeeping-tasks.store');
});

Route::middleware(['auth', 'role:admin,manager,receptionist,maintenance'])->group(function () {
    Route::get('/maintenance-requests/create', [MaintenanceController::class, 'create'])->name('maintenance-requests.create');
    Route::post('/maintenance-requests', [MaintenanceController::class, 'store'])->name('maintenance-requests.store');
});

Route::middleware(['auth', 'role:admin,manager,housekeeper'])->group(function () {
    Route::get('/housekeeping', [RoomController::class, 'housekeeping'])->name('rooms.housekeeping');
    Route::get('/housekeeping/tasks', [HousekeepingController::class, 'index'])->name('housekeeping-tasks.index');
    Route::post('/housekeeping-tasks/{task}/assign', [HousekeepingController::class, 'assign'])->name('housekeeping-tasks.assign');
    Route::post('/housekeeping-tasks/{task}/start', [HousekeepingController::class, 'start'])->name('housekeeping-tasks.start');
    Route::post('/housekeeping-tasks/{task}/complete', [HousekeepingController::class, 'complete'])->name('housekeeping-tasks.complete');
    Route::post('/housekeeping-tasks/{task}/cancel', [HousekeepingController::class, 'cancel'])->name('housekeeping-tasks.cancel');
});

Route::middleware(['auth', 'role:admin,manager,maintenance'])->group(function () {
    Route::get('/maintenance', [RoomController::class, 'maintenance'])->name('rooms.maintenance');
    Route::get('/maintenance/requests', [MaintenanceController::class, 'index'])->name('maintenance-requests.index');
    Route::post('/maintenance-requests/{maintenance_request}/assign', [MaintenanceController::class, 'assign'])->name('maintenance-requests.assign');
    Route::post('/maintenance-requests/{maintenance_request}/start', [MaintenanceController::class, 'start'])->name('maintenance-requests.start');
    Route::post('/maintenance-requests/{maintenance_request}/resolve', [MaintenanceController::class, 'resolve'])->name('maintenance-requests.resolve');
    Route::post('/maintenance-requests/{maintenance_request}/cancel', [MaintenanceController::class, 'cancel'])->name('maintenance-requests.cancel');
});

Route::middleware(['auth', 'role:guest'])->prefix('portal')->name('guest.')->group(function () {
    Route::get('/', [GuestPortalController::class, 'index'])->name('portal');
    Route::get('/reservations', [GuestPortalController::class, 'reservations'])->name('reservations');
    Route::get('/reservations/{reservation}', [GuestPortalController::class, 'reservation'])->name('reservations.show');
    Route::get('/invoices', [GuestPortalController::class, 'invoices'])->name('invoices');
    Route::get('/invoices/{invoice}', [GuestPortalController::class, 'invoice'])->name('invoices.show');
    Route::get('/requests', [GuestPortalController::class, 'requests'])->name('requests');
    Route::post('/requests', [GuestPortalController::class, 'storeRequest'])->name('requests.store');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/test', function () {
        return 'You are an administrator.';
    });
});

require __DIR__.'/auth.php';
