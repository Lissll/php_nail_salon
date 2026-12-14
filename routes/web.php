<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Публичные маршруты (доступны всем)
Route::get('/', [DashboardController::class, 'index'])->name('home');
Route::get('/services', [ServiceController::class, 'publicIndex'])->name('services.public');
Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');

// Аутентификация
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

// Защищенные маршруты (только для авторизованных)
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/masters/{master}', [ProfileController::class, 'master'])->name('masters.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    
    Route::get('/services/list', [ServiceController::class, 'index'])->name('services.index');
    
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->middleware('role:client')->name('notifications.read');
    Route::middleware(['role:admin,manager,client'])->group(function () {
        Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::get('/appointments/create-combo/{combo}', [AppointmentController::class, 'createCombo'])->name('appointments.create-combo');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/combo', [AppointmentController::class, 'storeCombo'])->name('appointments.store-combo');
        Route::post('/appointments/available-slots', [AppointmentController::class, 'getAvailableSlots'])->name('appointments.available-slots');
    });

    Route::middleware(['role:admin,manager,master'])->group(function () {
        Route::post('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.update-status');
    });

    Route::middleware(['role:admin,manager'])->group(function () {
        Route::get('/appointments/{appointment}/edit', [AppointmentController::class, 'edit'])->name('appointments.edit');
        Route::put('/appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
        Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');
    });

    Route::middleware(['role:admin,manager'])->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::get('/contacts/edit', [ContactController::class, 'edit'])->name('contacts.edit');
        Route::put('/contacts', [ContactController::class, 'update'])->name('contacts.update');
        Route::get('/archive', [ArchiveController::class, 'index'])->name('archive.index');
        Route::post('/archive/{type}/{id}/restore', [ArchiveController::class, 'restore'])->name('archive.restore');
        Route::get('/services/manage', [ServiceController::class, 'manage'])->name('services.manage');
        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
        Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

        Route::get('/promotions/manage', [PromotionController::class, 'manage'])->name('promotions.manage');
        Route::post('/promotions/codes', [PromotionController::class, 'storeCode'])->name('promotions.codes.store');
        Route::patch('/promotions/codes/{promoCode}/toggle', [PromotionController::class, 'toggleCode'])->name('promotions.codes.toggle');
        Route::delete('/promotions/codes/{promoCode}', [PromotionController::class, 'destroyCode'])->name('promotions.codes.destroy');
        Route::post('/promotions/daily', [PromotionController::class, 'storeDaily'])->name('promotions.daily.store');
        Route::delete('/promotions/daily/{dailyServicePromotion}', [PromotionController::class, 'destroyDaily'])->name('promotions.daily.destroy');
        Route::post('/promotions/combos', [PromotionController::class, 'storeCombo'])->name('promotions.combo.store');
        Route::put('/promotions/combos/{combo}', [PromotionController::class, 'updateCombo'])->name('promotions.combo.update');
        Route::delete('/promotions/combos/{combo}', [PromotionController::class, 'destroyCombo'])->name('promotions.combo.destroy');
    });
});