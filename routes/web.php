<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::view('/about', 'public.about')->name('about');
Route::get('/services', [PublicController::class, 'services'])->name('services.index');
Route::get('/services/{service}/image', [PublicController::class, 'image'])->name('services.image');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/pets/{pet}/image', [PetController::class, 'image'])->name('pets.image');

    Route::middleware('role:customer')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profile/photo', [ProfileController::class, 'image'])->name('profile.image');
        Route::patch('/profile/photo', [ProfileController::class, 'updateImage'])->name('profile.image.update');
        Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
        Route::get('/pets/breeds/{species}', [PetController::class, 'breeds'])
            ->whereIn('species', ['dog', 'cat'])->middleware('throttle:60,1')->name('pets.breeds');
        Route::resource('pets', PetController::class);

        Route::get('/appointments/intervals', [AppointmentController::class, 'intervals'])->middleware('throttle:120,1')->name('appointments.intervals');
        Route::post('/appointments/availability', [AppointmentController::class, 'availability'])->middleware('throttle:120,1')->name('appointments.availability');
        Route::resource('appointments', AppointmentController::class)->only(['index', 'create', 'store', 'show']);
    });

    Route::view('/admin', 'account.welcome', ['title' => 'Admin dashboard'])
        ->middleware('role:admin')->name('admin.dashboard');
});
