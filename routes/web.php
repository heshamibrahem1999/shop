<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Vendor\Create as CreateVendor;
use App\Livewire\Vendor\Dashboard as VendorDashboard;
use App\Livewire\Vendor\Index as VendorIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});


Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')
    ->prefix('vendor')
    ->name('vendor.')
    ->group(function (): void {
        Route::get('/', VendorIndex::class)->name('index');
        Route::get('/create', CreateVendor::class)->name('create');
        Route::get('/{vendor}/dashboard', VendorDashboard::class)->name('dashboard');
    });
