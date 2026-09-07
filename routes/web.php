<?php

use App\Http\Controllers\Admin\StoreSettingsController as AdminStoreSettings;
use App\Http\Controllers\Api\Store\AccountPagesController;
use App\Http\Controllers\Api\Store\CheckoutController;
use App\Http\Controllers\Api\Store\MessageController;
use App\Http\Controllers\Api\Store\MyOrdersApiController;
use App\Http\Controllers\Api\Store\NewsletterController;
use App\Http\Controllers\QuickBooksController;
use App\Http\Controllers\StoreAuthController;
use App\Http\Controllers\StoreFrontController;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

// ------------------------------------------------------------------\\
// Passport::routes();

// Login route will be defined explicitly below with middleware

Route::get('password/find/{token}', 'PasswordResetController@find');

// Route::middleware(['web','auth:web','Is_Active'])->group(function () {
//     Route::get('/admin/store/settings', [AdminStoreSettings::class, 'show']);
//     Route::post('/admin/store/settings', [AdminStoreSettings::class, 'update']);
// });

$installed = Storage::disk('public')->exists('installed');

// ------------------------------------------------------------------\\
// ONLINE STORE ROUTES (Only if installed)
if ($installed === true) {

    Route::middleware(['web', 'request.safety', 'store.enabled'])->group(function () {

        Route::get('/lang/{locale}', function ($locale) {
            $supported = ['en', 'fr', 'es', 'ar'];

            // Use provided locale if supported, otherwise fallback to 'en'
            $chosen = in_array($locale, $supported, true) ? $locale : 'en';

            // Store in session
            session(['locale' => $chosen]);

            // Optionally persist for a year via cookie
            Cookie::queue('locale', $chosen, 60 * 24 * 365, '/');

            return back();
        })->name('lang.switch');

        // Store Pages at Root
        Route::get('/', [StoreFrontController::class, 'index'])->name('store.index');
        Route::get('/shop', [StoreFrontController::class, 'shop'])->name('store.shop');
        Route::get('/product/{identifier}', [StoreFrontController::class, 'productDetail'])->name('store.product.show');
        Route::get('/contact', [StoreFrontController::class, 'contact'])->name('store.contact');
        Route::post('/contact', [StoreFrontController::class, 'sendContact'])->name('store.contact.send');
        Route::post('/store/orders', [CheckoutController::class, 'store'])->name('store.orders.store');
        Route::get('/collections/{slug}', [StoreFrontController::class, 'collection'])->name('store.collection.show');
        Route::get('/api/store/live-search', [StoreFrontController::class, 'liveSearch'])->name('store.liveSearch');

        Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');
        Route::post('/contact/send', [MessageController::class, 'store'])->name('store.contact.send.legacy');

        // Backward compatibility 301 redirects for /online_store
        Route::get('/online_store', function () {
            return redirect('/', 301);
        });
        Route::get('/online_store/shop', function () {
            return redirect('/shop', 301);
        });
        Route::get('/online_store/contact', function () {
            return redirect('/contact', 301);
        });
        Route::get('/online_store/product/{identifier}', function ($identifier) {
            return redirect('/product/' . $identifier, 301);
        });
        Route::get('/online_store/{any}', function ($any) {
            return redirect('/' . $any, 301);
        })->where('any', '.*');

        // Account pages (require login on 'store' guard)
        Route::middleware(['web', 'auth:store'])->group(function () {
            Route::view('/checkout', 'store.checkout')->name('checkout');
            Route::view('/thank-you', 'store.thank-you')->name('store.thankyou');

            Route::get('/account', [AccountPagesController::class, 'account'])->name('account');
            Route::put('/account', [AccountPagesController::class, 'update'])->name('account.update');
            Route::get('/account/orders', [AccountPagesController::class, 'orders'])->name('account.orders');
            Route::get('/account/orders/{id}', function ($id) {
                return view('store.order-show', ['id' => $id]);
            })->name('account.order.show');

            // Customer's own orders (JSON for the account orders table)
            Route::get('/my/orders', [MyOrdersApiController::class, 'index'])->name('my_orders.index');
            Route::get('/my/orders/{id}', [MyOrdersApiController::class, 'show'])->name('my_orders.show');
        });

        // Customer Auth pages (only for guests of 'store' guard)
        Route::middleware('guest:store')->group(function () {
            Route::get('/customer/login', [StoreAuthController::class, 'showLogin'])->name('store.login.show');
            Route::post('/customer/login', [StoreAuthController::class, 'login'])->name('store.login');

            Route::get('/customer/register', [StoreAuthController::class, 'showRegister'])->name('store.register.show');
            Route::post('/customer/register', [StoreAuthController::class, 'register'])->name('store.register');
        });

        // Customer Logout (must be logged in on 'store')
        Route::post('/customer/logout', [StoreAuthController::class, 'logout'])
            ->middleware('auth:store')->name('store.logout');

    });

} else {
    // if not installed: redirect to /setup
    Route::any('/online_store/{any?}', function () {
        return redirect('/setup');
    })->where('any', '.*');
}

// ------------------------------------------------------------------\\

$installed = Storage::disk('public')->exists('installed');

if ($installed === false) {
    Route::get('/setup', [
        'uses' => 'SetupController@viewCheck',
    ])->name('setup');

    Route::get('/setup/step-1', [
        'uses' => 'SetupController@viewStep1',
    ]);

    Route::post('/setup/step-2', [
        'as' => 'setupStep1', 'uses' => 'SetupController@setupStep1',
    ]);

    Route::post('/setup/testDB', [
        'as' => 'testDB', 'uses' => 'TestDbController@testDB',
    ]);

    Route::get('/setup/step-2', [
        'uses' => 'SetupController@viewStep2',
    ]);

    Route::get('/setup/step-3', [
        'uses' => 'SetupController@viewStep3',
    ]);

    Route::get('/setup/finish', function () {

        return view('setup.finishedSetup');
    });

    Route::get('/setup/getNewAppKey', [
        'as' => 'getNewAppKey', 'uses' => 'SetupController@getNewAppKey',
    ]);

    Route::get('/setup/getPassport', [
        'as' => 'getPassport', 'uses' => 'SetupController@getPassport',
    ]);

    Route::get('/setup/getMegrate', [
        'as' => 'getMegrate', 'uses' => 'SetupController@getMegrate',
    ]);

    Route::post('/setup/step-3', [
        'as' => 'setupStep2', 'uses' => 'SetupController@setupStep2',
    ]);

    Route::post('/setup/step-4', [
        'as' => 'setupStep3', 'uses' => 'SetupController@setupStep3',
    ]);

    Route::post('/setup/step-5', [
        'as' => 'setupStep4', 'uses' => 'SetupController@setupStep4',
    ]);

    Route::post('/setup/lastStep', [
        'as' => 'lastStep', 'uses' => 'SetupController@lastStep',
    ]);

    Route::get('setup/lastStep', function () {
        return redirect('/setup', 301);
    });

} else {
    Route::any('/setup/{vue}', function () {
        abort(403);
    });
}

Route::group(['middleware' => ['web', 'auth:web', 'Is_Active']], function () {

    // QuickBooks OAuth + status
    Route::get('/quickbooks/connect', [QuickBooksController::class, 'connect'])->name('quickbooks.connect');
    Route::get('/quickbooks/callback', [QuickBooksController::class, 'callback'])->name('quickbooks.callback');

    // Google Calendar OAuth (for booking events)
    Route::get('/google-calendar/connect', [\App\Http\Controllers\GoogleCalendarConnectController::class, 'connect'])->name('google_calendar.connect');
    Route::get('/google-calendar/callback', [\App\Http\Controllers\GoogleCalendarConnectController::class, 'callback'])->name('google_calendar.callback');
    Route::get('/google-calendar/disconnect', [\App\Http\Controllers\GoogleCalendarConnectController::class, 'disconnect'])->name('google_calendar.disconnect');
});

// ------------------------------------------------------------------\\

// Admin and POS Shortcuts
Route::get('/admin', function () {
    if (auth()->guard('web')->check()) {
        return redirect('/app/dashboard');
    }
    return redirect('/login');
})->name('admin');

Route::get('/pos', function () {
    if (auth()->guard('web')->check()) {
        return redirect('/app/pos');
    }
    return redirect('/login');
})->name('pos.shortcut');

// POS Single Page Application
Route::group(['middleware' => ['web', 'auth:web', 'Is_Active', 'request.safety']], function () {

    Route::get('/app/{vue?}', function () {
        $installed = Storage::disk('public')->exists('installed');
        if ($installed === false) {
            return redirect('/setup');
        } else {
            return view('layouts.master');
        }
    })->where('vue', '.*')->name('app.spa');

});

// Laravel 12 compatibility: define auth routes explicitly (laravel/ui optional)
Route::get('login', 'Auth\LoginController@showLoginForm')->name('login');
Route::post('login', 'Auth\LoginController@login');
Route::post('logout', 'Auth\LoginController@logout')->name('logout');

// Password Reset Routes...
Route::get('password/reset', 'Auth\\ForgotPasswordController@showLinkRequestForm')->name('password.request');
Route::post('password/email', 'Auth\\ForgotPasswordController@sendResetLinkEmail')->name('password.email');
Route::get('password/reset/{token}', 'Auth\\ResetPasswordController@showResetForm')->name('password.reset');
Route::post('password/reset', 'Auth\\ResetPasswordController@reset')->name('password.update');

// Email Verification Routes...
Route::get('email/verify', 'Auth\\VerificationController@show')->name('verification.notice');
Route::get('email/verify/{id}/{hash}', 'Auth\\VerificationController@verify')->name('verification.verify');
Route::post('email/resend', 'Auth\\VerificationController@resend')->name('verification.resend');

// ------------------------- -UPDATE ----------------------------------------\\

Route::group(['middleware' => ['web', 'auth:web', 'Is_Active']], function () {

    Route::get('/update', 'UpdateController@viewStep1');

    Route::get('/update/finish', function () {

        return view('update.finishedUpdate');
    });

    Route::post('/update/lastStep', [
        'as' => 'update_lastStep', 'uses' => 'UpdateController@lastStep',
    ]);

});

// -------------------- Public Customer Display (token-guarded) --------------------
// Standalone public page that mounts its own Vue app. Does not affect existing SPA.
Route::get('/customer-display', function (HttpRequest $request) {
    $token = $request->query('token');
    if (! $token || $token !== cache('customer_display_token')) {
        abort(403, 'Unauthorized display access');
    }

    return view('customer_display');
})->middleware(['web']);
