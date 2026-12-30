<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Orders\InvoiceController;
use App\Http\Controllers\Pwa\PwaController;
use App\Http\Controllers\Seo\SitemapController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\StoreController;
use App\Http\Controllers\Vendor\ReportExportController;
use App\Livewire\Admin\Audit\Index as AdminAudit;
use App\Livewire\Admin\Categories\CategoryForm;
use App\Livewire\Admin\Categories\Index as AdminCategories;
use App\Livewire\Admin\Coupons\CouponForm;
use App\Livewire\Admin\Coupons\Index as AdminCoupons;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\GiftCards\Index as AdminGiftCards;
use App\Livewire\Admin\Orders\Index as AdminOrders;
use App\Livewire\Admin\Orders\Show as AdminOrderShow;
use App\Livewire\Admin\Payouts\Index as AdminPayouts;
use App\Livewire\Admin\Products\Index as AdminProducts;
use App\Livewire\Admin\Questions\Index as AdminQuestions;
use App\Livewire\Admin\Returns\Index as AdminReturns;
use App\Livewire\Admin\Reviews\Index as AdminReviews;
use App\Livewire\Admin\Search\Index as AdminSearch;
use App\Livewire\Admin\SearchAnalytics\Index as AdminSearchAnalytics;
use App\Livewire\Admin\Vendors\Index as AdminVendors;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Checkout\Checkout;
use App\Livewire\Loyalty\Index as LoyaltyIndex;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Orders\Index as OrdersIndex;
use App\Livewire\Orders\Show as OrderShow;
use App\Livewire\Storefront\CartPage;
use App\Livewire\Storefront\ComparePage;
use App\Livewire\Storefront\WishlistPage;
use App\Livewire\Vendor\Create as CreateVendor;
use App\Livewire\Vendor\Dashboard as VendorDashboard;
use App\Livewire\Vendor\Index as VendorIndex;
use App\Livewire\Vendor\Inventory\Index as VendorInventory;
use App\Livewire\Vendor\Orders\Index as VendorOrders;
use App\Livewire\Vendor\Orders\Show as VendorOrderShow;
use App\Livewire\Vendor\Payouts\Index as VendorPayouts;
use App\Livewire\Vendor\Products\Index as VendorProducts;
use App\Livewire\Vendor\Products\ProductForm;
use App\Livewire\Vendor\Products\Variants as VendorProductVariants;
use App\Livewire\Vendor\Reports\Index as VendorReports;
use App\Livewire\Vendor\Reviews\Index as VendorReviews;
use App\Livewire\Vendor\Shipping\Index as VendorShipping;
use App\Livewire\Vendor\Team\Index as VendorTeam;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.service-worker');
Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');
Route::post('/locale/{locale}', [LocaleController::class, 'update'])->name('locale.update');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/search/suggestions', [ProductController::class, 'suggestions'])
    ->middleware('throttle:60,1')
    ->name('search.suggestions');
Route::get('/store/{slug}', [StoreController::class, 'show'])->name('store.show');
Route::get('/compare', ComparePage::class)->name('compare.index');
Route::get('/products/{vendorSlug}/{productSlug}', [ProductController::class, 'show'])->name('products.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::get('/cart', CartPage::class)->name('cart.index');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/checkout', Checkout::class)->name('checkout.index');
    Route::get('/orders', OrdersIndex::class)->name('orders.index');
    Route::get('/orders/{order}', OrderShow::class)->name('orders.show');
    Route::get('/orders/{order}/invoice', [InvoiceController::class, 'show'])->name('orders.invoice');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/wishlist', WishlistPage::class)->name('wishlist.index');
    Route::get('/notifications', NotificationsIndex::class)->name('notifications.index');
    Route::get('/loyalty', LoyaltyIndex::class)->name('loyalty.index');
});

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', VerifyEmail::class)->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'verified', 'seller'])
    ->prefix('vendor')
    ->name('vendor.')
    ->group(function (): void {
        Route::get('/', VendorIndex::class)->name('index');
        Route::get('/create', CreateVendor::class)->name('create');
        Route::get('/{vendor}/dashboard', VendorDashboard::class)->name('dashboard');
        Route::get('/{vendor}/products', VendorProducts::class)->name('products.index');
        Route::get('/{vendor}/products/create', ProductForm::class)->name('products.create');
        Route::get('/{vendor}/products/{product}/edit', ProductForm::class)->name('products.edit');
        Route::get('/{vendor}/products/{product}/variants', VendorProductVariants::class)->name('products.variants');
        Route::get('/{vendor}/inventory', VendorInventory::class)->name('inventory.index');
        Route::get('/{vendor}/orders', VendorOrders::class)->name('orders.index');
        Route::get('/{vendor}/orders/{order}', VendorOrderShow::class)->name('orders.show');
        Route::get('/{vendor}/reviews', VendorReviews::class)->name('reviews.index');
        Route::get('/{vendor}/team', VendorTeam::class)->name('team.index');
        Route::get('/{vendor}/reports', VendorReports::class)->name('reports.index');
        Route::get('/{vendor}/reports/orders.csv', [ReportExportController::class, 'orders'])->name('reports.orders.csv');
        Route::get('/{vendor}/reports/products.csv', [ReportExportController::class, 'products'])->name('reports.products.csv');
        Route::get('/{vendor}/shipping', VendorShipping::class)->name('shipping.index');
        Route::get('/{vendor}/payouts', VendorPayouts::class)->name('payouts.index');
    });

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', AdminDashboard::class)->name('dashboard');
        Route::get('/vendors', AdminVendors::class)->name('vendors.index');
        Route::get('/products', AdminProducts::class)->name('products.index');
        Route::get('/categories', AdminCategories::class)->name('categories.index');
        Route::get('/categories/create', CategoryForm::class)->name('categories.create');
        Route::get('/categories/{category}/edit', CategoryForm::class)->name('categories.edit');
        Route::get('/orders', AdminOrders::class)->name('orders.index');
        Route::get('/orders/{order}', AdminOrderShow::class)->name('orders.show');
        Route::get('/reviews', AdminReviews::class)->name('reviews.index');
        Route::get('/returns', AdminReturns::class)->name('returns.index');
        Route::get('/audit', AdminAudit::class)->name('audit.index');
        Route::get('/search', AdminSearch::class)->name('search.index');
        Route::get('/coupons', AdminCoupons::class)->name('coupons.index');
        Route::get('/coupons/create', CouponForm::class)->name('coupons.create');
        Route::get('/coupons/{coupon}/edit', CouponForm::class)->name('coupons.edit');
        Route::get('/payouts', AdminPayouts::class)->name('payouts.index');
        Route::get('/gift-cards', AdminGiftCards::class)->name('gift-cards.index');
        Route::get('/questions', AdminQuestions::class)->name('questions.index');
        Route::get('/search-analytics', AdminSearchAnalytics::class)->name('search-analytics.index');
    });
