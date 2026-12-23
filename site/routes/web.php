<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PageController;
use App\Livewire\Checkout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Pages keep Baianati Platform's paths (/home, /menu, /checkout, /about, /contact, /terms, /privacy)
| so old links and printed QR codes (?table=…&source=qr) keep working.
*/
Route::get('/', fn (Request $request) => redirect()->to('/home'.($request->getQueryString() ? '?'.$request->getQueryString() : '')));
Route::get('/home', [PageController::class, 'home'])->name('home');
Route::get('/menu', [PageController::class, 'menu'])->name('menu');
Route::livewire('/checkout', Checkout::class)->name('checkout');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');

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
    Route::post('/lines', 'store')->middleware('throttle:120,1')->name('lines.store');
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
