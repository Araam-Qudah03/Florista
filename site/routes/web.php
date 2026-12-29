<?php

use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\AdminAppLoginController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Ops\AuthController;
use App\Http\Controllers\Ops\PrintOrderController;
use App\Http\Controllers\Ops\QrController;
use App\Http\Controllers\Ops\ReceiptController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\WaiterCallController;
use App\Livewire\Checkout;
use App\Livewire\Ops\Board;
use App\Livewire\OrderTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Pages keep Baianati Platform's paths (/home, /menu, /checkout, /about, /contact, /terms, /privacy)
| so old links and printed QR codes (?table=…&source=qr) keep working.
*/
Route::get('/', fn (Request $request) => redirect()->to('/home'.($request->getQueryString() ? '?'.$request->getQueryString() : '')));
Route::get('/home', [PageController::class, 'home'])->name('home');
Route::get('/menu', [PageController::class, 'menu'])->name('menu');
Route::get('/booking/{product}', [PageController::class, 'booking'])->whereNumber('product')->name('booking');
Route::livewire('/checkout', Checkout::class)->name('checkout');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');

// The customer's orders: "my orders" and one order's tracking page (success screen right after placing it). Each
// customer sees only their own, and the browser keeps no copy that the next person could go back to.
Route::middleware('cache.headers:no_store,private')->group(function (): void {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::livewire('/orders/{order}', OrderTracker::class)->name('orders.show');
});
Route::post('/orders/sign-out', [OrderController::class, 'signOut'])->name('orders.sign-out');

// "Call the waiter" from a table session
Route::get('/waiter-calls/status', [WaiterCallController::class, 'status'])->name('waiter.status');
Route::post('/waiter-calls', [WaiterCallController::class, 'store'])->middleware('throttle:10,1,waiter:')->name('waiter.store');

// «طرق الطلب» on the home page: remember delivery or pickup for checkout, then open the menu
Route::get('/order/{channel}', function (Request $request, string $channel) {
    $request->session()->put('checkout.method', $channel);

    return redirect()->route('menu');
})->whereIn('channel', ['delivery', 'pickup'])->name('order.channel');

// Language for the whole session
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->whereIn('locale', ['ar', 'en'])->name('locale');
Route::get('/storefront/locale/toggle', [LocaleController::class, 'toggle']);

// Cart (session) for the menu, the item sheet and the home page
Route::prefix('cart')->name('cart.')->controller(CartController::class)->group(function (): void {
    Route::get('/', 'show')->name('show');
    Route::post('/lines', 'store')->middleware('throttle:120,1,cart:')->name('lines.store');
    Route::patch('/lines/{key}', 'update')->name('lines.update');
    Route::delete('/lines/{key}', 'destroy')->name('lines.destroy');
    Route::post('/products/{product}/decrement', 'decrement')->whereNumber('product')->name('products.decrement');
});

// Old platform links without a page of their own
Route::get('/product/details/{product}', [LegacyRedirectController::class, 'productById'])->whereNumber('product');
Route::get('/product/{slug}', [LegacyRedirectController::class, 'product']);
Route::get('/categories/{category}', [LegacyRedirectController::class, 'category'])->whereNumber('category');
Route::permanentRedirect('/categories', '/menu');
Route::permanentRedirect('/manage-branches', '/contact');

/*
| The shop team: live orders screen (platform "إدارة العمليات"), printable QR cards and CliQ receipts.
*/
Route::prefix('ops')->name('ops.')->middleware('ops.arabic')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::post('/login/dev', [AuthController::class, 'devLogin'])->name('login.dev');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware(['auth', 'staff'])->group(function (): void {
        Route::livewire('/', Board::class)->middleware('permission:orders.view')->name('board');
        Route::get('/qr', [QrController::class, 'index'])->name('qr');
        Route::get('/qr/{salesUnit}.svg', [QrController::class, 'download'])->name('qr.download');
        Route::get('/orders/{order}/receipt', ReceiptController::class)->middleware('permission:orders.view')->name('receipt');
        Route::get('/orders/{order}/print', PrintOrderController::class)->middleware('permission:orders.view')->name('print');
    });
});

// Web admin (Filament, /admin): Arabic / English switch from the user menu
Route::get('/admin-language', LanguageController::class)->middleware(['auth', 'staff'])->name('admin.language');

// One-time link from the dashboard app: 60 seconds, single use, owners only
Route::get('/app-login/{token}', AdminAppLoginController::class)->middleware('throttle:30,1,app-login:')->name('admin.app-login');
