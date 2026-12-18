<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubCategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\Store\AccountController as ApiAccountController;
use App\Http\Controllers\Api\Store\AuthController as ApiAuthController;
use App\Http\Controllers\Api\Store\BootstrapController as ApiBootstrapController;
use App\Http\Controllers\Api\Store\CartController as ApiCartController;
use App\Http\Controllers\Api\Store\CatalogController as ApiCatalogController;
use App\Http\Controllers\Api\Store\CheckoutController as ApiCheckoutController;
use App\Http\Controllers\Api\Store\ReviewController as ApiReviewController;
use App\Http\Controllers\Api\Store\WishlistController as ApiWishlistController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StoreShellController;

use Illuminate\Support\Facades\Route;

// ================= STOREFRONT (React single-page app) =================
// Every URL below opens the same HTML shell (resources/views/storefront.blade.php).
// React Router (resources/js/store) draws the actual page and talks to the JSON API further down.
Route::get('/', StoreShellController::class)->name('store.home');
Route::get('/shop', StoreShellController::class)->name('store.shop');
Route::get('/product/{slug}', [StoreShellController::class, 'product'])->name('store.product');
Route::get('/contact', StoreShellController::class)->name('store.contact');
Route::get('/page/{slug}', StoreShellController::class)->name('store.page');
Route::get('/cart', StoreShellController::class)->name('store.cart');
Route::get('/checkout', StoreShellController::class)->name('store.checkout');
Route::get('/checkout/payment', StoreShellController::class)->name('store.checkout.payment');
Route::get('/order/{number}', StoreShellController::class)->name('store.order.success');

// customer sign in / sign up / password reset (already signed-in users are sent away)
Route::middleware('guest')->group(function () {
    Route::get('/signin', StoreShellController::class)->name('signin');
    Route::get('/signup', StoreShellController::class)->name('signup');
    Route::get('/forgot-password', StoreShellController::class)->name('password.request');
    Route::get('/reset-password/{token}', StoreShellController::class)->name('password.reset');
});

// customer pages (guests are sent to /signin)
Route::middleware('auth')->group(function () {
    Route::get('/wishlist', StoreShellController::class)->name('store.wishlist');
    Route::get('/account', StoreShellController::class)->name('store.account.index');
    Route::get('/account/orders', StoreShellController::class)->name('store.account.orders');
    Route::get('/account/orders/{number}', StoreShellController::class)->name('store.account.orders.show');
    Route::get('/account/addresses', StoreShellController::class)->name('store.account.addresses');
});

// ================= STOREFRONT JSON API (used by React) =================
// Same "web" session + CSRF protection as before, so the cart and login keep working.
Route::prefix('api/store')->name('api.store.')->group(function () {
    Route::get('bootstrap', ApiBootstrapController::class)->name('bootstrap');

    // catalogue
    Route::get('home', [ApiCatalogController::class, 'home'])->name('home');
    Route::get('shop', [ApiCatalogController::class, 'shop'])->name('shop');
    Route::get('products/{slug}', [ApiCatalogController::class, 'product'])->name('product');
    Route::get('contact', [ApiCatalogController::class, 'contact'])->name('contact');
    Route::get('pages/{slug}', [ApiCatalogController::class, 'page'])->name('page');

    // cart
    Route::get('cart', [ApiCartController::class, 'index'])->name('cart');
    Route::post('cart/add', [ApiCartController::class, 'add'])->name('cart.add');
    Route::patch('cart', [ApiCartController::class, 'update'])->name('cart.update');
    Route::delete('cart', [ApiCartController::class, 'remove'])->name('cart.remove');

    // checkout
    Route::get('checkout', [ApiCheckoutController::class, 'show'])->name('checkout');
    Route::post('checkout', [ApiCheckoutController::class, 'place'])->middleware('throttle:10,1')->name('checkout.place');
    Route::get('checkout/payment', [ApiCheckoutController::class, 'payment'])->name('checkout.payment');
    Route::post('checkout/razorpay/verify', [ApiCheckoutController::class, 'verifyPayment'])->middleware('throttle:10,1')->name('checkout.verify');
    Route::get('orders/{number}/success', [ApiCheckoutController::class, 'success'])->name('order.success');

    // customer auth
    Route::post('signin', [ApiAuthController::class, 'signin'])->middleware('throttle:10,1')->name('signin');
    Route::post('signup', [ApiAuthController::class, 'signup'])->middleware('throttle:10,1')->name('signup');
    Route::post('forgot-password', [ApiAuthController::class, 'forgotPassword'])->middleware('throttle:5,1')->name('password.forgot');
    Route::post('reset-password', [ApiAuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.reset');
    Route::post('logout', [ApiAuthController::class, 'logout'])->name('logout');

    // logged-in customers
    Route::middleware('auth')->group(function () {
        Route::get('wishlist', [ApiWishlistController::class, 'index'])->name('wishlist');
        Route::post('wishlist/{product}', [ApiWishlistController::class, 'toggle'])->name('wishlist.toggle');
        Route::delete('wishlist/{product}', [ApiWishlistController::class, 'destroy'])->name('wishlist.remove');

        Route::post('products/{product}/review', [ApiReviewController::class, 'store'])->name('review.store');

        Route::get('account', [ApiAccountController::class, 'index'])->name('account');
        Route::patch('account/profile', [ApiAccountController::class, 'updateProfile'])->name('account.profile');
        Route::patch('account/password', [ApiAccountController::class, 'updatePassword'])->name('account.password');

        Route::get('account/addresses', [ApiAccountController::class, 'addresses'])->name('account.addresses');
        Route::post('account/addresses', [ApiAccountController::class, 'storeAddress'])->name('account.addresses.store');
        Route::patch('account/addresses/{address}', [ApiAccountController::class, 'updateAddress'])->name('account.addresses.update');
        Route::patch('account/addresses/{address}/default', [ApiAccountController::class, 'setDefaultAddress'])->name('account.addresses.default');
        Route::delete('account/addresses/{address}', [ApiAccountController::class, 'deleteAddress'])->name('account.addresses.delete');

        Route::get('account/orders', [ApiAccountController::class, 'orders'])->name('account.orders');
        Route::get('account/orders/{number}', [ApiAccountController::class, 'showOrder'])->name('account.orders.show');
    });
});

// logout (works for both admin and customer)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ================= ADMIN LOGIN (login only) =================
Route::prefix('admin')->name('admin.')->middleware('guest')->group(function () {
    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
});

// ================= ADMIN PANEL (logged-in admins only) =================
Route::middleware(['auth', 'admin'])->group(function () {

    Route::get('/admin', function () {
        return redirect()->route('admin.dashboard');
    });

Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
Route::get('/notifications', [\App\Http\Controllers\Admin\NotificationController::class, 'index'])->name('admin.notifications.index');
Route::post('/notifications/read-all', [\App\Http\Controllers\Admin\NotificationController::class, 'readAll'])->name('admin.notifications.read-all');
Route::get('/notifications/{notification}/read', [\App\Http\Controllers\Admin\NotificationController::class, 'read'])->name('admin.notifications.read');
Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('orders', OrderController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('orders/{order}/label', [OrderController::class, 'label'])->name('orders.label');
        Route::delete('products/{product}/gallery', [ProductController::class, 'deleteGalleryImage'])
        ->name('products.gallery.destroy');
        Route::resource('products', ProductController::class);
        Route::resource('categories', CategoryController::class);
        Route::resource('sub-categories', SubCategoryController::class);
        Route::resource('brands', BrandController::class);
        Route::resource('banners', BannerController::class)->except(['show']);
        Route::resource('users', UserController::class);


// Product Review Management
Route::get('reviews', [\App\Http\Controllers\Admin\ReviewController::class, 'index'])
    ->name('reviews.index');

Route::get('reviews/{review}', [\App\Http\Controllers\Admin\ReviewController::class, 'show'])
    ->name('reviews.show');

Route::get('reviews/{review}/edit', [\App\Http\Controllers\Admin\ReviewController::class, 'edit'])
    ->name('reviews.edit');

Route::put('reviews/{review}', [\App\Http\Controllers\Admin\ReviewController::class, 'update'])
    ->name('reviews.update');

Route::post('reviews/{review}/approve', [\App\Http\Controllers\Admin\ReviewController::class, 'approve'])
    ->name('reviews.approve');

Route::post('reviews/{review}/reject', [\App\Http\Controllers\Admin\ReviewController::class, 'reject'])
    ->name('reviews.reject');

Route::delete('reviews/{review}', [\App\Http\Controllers\Admin\ReviewController::class, 'destroy'])
    ->name('reviews.destroy');


        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
        Route::get('/profile', [App\Http\Controllers\Admin\ProfileController::class, 'show'])->name('admin.profile.show');
        Route::put('/profile', [App\Http\Controllers\Admin\ProfileController::class, 'update'])->name('admin.profile.update');
    // template pages (kept so existing links such as /profile still work)
    $pages = [
        'calendar' => ['pages.calendar', 'Calendar'],
        'form-elements' => ['pages.forms.form-elements', 'Form Elements'],
        'basic-tables' => ['pages.tables.basic-tables', 'Basic Tables'],
        'blank' => ['pages.pages.blank', 'Blank'],
        'error-404' => ['pages.errors.error-404', 'Error 404'],
        'line-chart' => ['pages.chart.line-chart', 'Line Chart'],
        'bar-chart' => ['pages.chart.bar-chart', 'Bar Chart'],
        'alerts' => ['pages.ui-elements.alerts', 'Alerts'],
        'avatars' => ['pages.ui-elements.avatars', 'Avatars'],
        'badge' => ['pages.ui-elements.badge', 'Badges'],
        'buttons' => ['pages.ui-elements.buttons', 'Buttons'],
        'images' => ['pages.ui-elements.images', 'Images'],
        'videos' => ['pages.ui-elements.videos', 'Videos'],
    ];

    foreach ($pages as $uri => [$view, $title]) {
        Route::get('/' . $uri, fn () => view($view, ['title' => $title]))->name($uri);
    }

    Route::redirect('/badges', '/badge');
});