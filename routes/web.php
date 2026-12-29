<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Vendor\Create as CreateVendor;
use App\Livewire\Vendor\Dashboard as VendorDashboard;
use App\Livewire\Vendor\Index as VendorIndex;
use App\Livewire\Vendor\Products\Index as VendorProducts;
use App\Livewire\Vendor\Products\ProductForm;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{vendorSlug}/{productSlug}', [ProductController::class, 'show'])->name('products.show');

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
        Route::get('/{vendor}/products', VendorProducts::class)->name('products.index');
        Route::get('/{vendor}/products/create', ProductForm::class)->name('products.create');
        Route::get('/{vendor}/products/{product}/edit', ProductForm::class)->name('products.edit');
    });
