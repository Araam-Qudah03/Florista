<?php

use App\Http\Controllers\Api\V1\Admin\AccountController;
use App\Http\Controllers\Api\V1\Admin\ChangeLogController;
use App\Http\Controllers\Api\V1\Admin\ContactMessageController;
use App\Http\Controllers\Api\V1\Admin\UnlockController;
use App\Http\Controllers\Api\V1\AdminLoginLinkController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\LiveController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProductImageController;
use App\Http\Controllers\Api\V1\ReceivingController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SalesController;
use App\Http\Controllers\Api\V1\SeenController;
use App\Http\Controllers\Api\V1\ShopStatusController;
use App\Http\Controllers\Api\V1\WaiterCallController;
use App\Http\Controllers\UserGuideController;
use Illuminate\Support\Facades\Route;

/*
| API for the shop's dashboard app (Flutter, Android first). Sanctum bearer tokens; active team accounts only.
| Every route names the permission it needs (App\Enums\Permission); the owner (admin) has them all.
| Documented in docs/API.md.
*/
Route::prefix('v1')->name('api.v1.')->middleware('api.locale')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login:')->name('login');

    Route::middleware(['auth:sanctum', 'staff', 'throttle:300,1'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        // Its own count (the last part): limits without a name share one count, which the live orders use up
        Route::post('/admin/login-link', [AdminLoginLinkController::class, 'store'])
            ->middleware(['owner', 'throttle:30,1,login-link:'])->name('admin.login-link');

        Route::get('/live', LiveController::class)->name('live');
        Route::post('/seen', SeenController::class)->name('seen');
        Route::get('/guide', UserGuideController::class)->name('guide');

        Route::middleware('permission:orders.view')->group(function (): void {
            Route::get('/orders/today', [OrderController::class, 'today'])->name('orders.today');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
            Route::get('/waiter-calls', [WaiterCallController::class, 'index'])->name('waiter-calls.index');
            Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/times', [BookingController::class, 'times'])->name('bookings.times');
            Route::get('/bookings/blocks', [BookingController::class, 'blocks'])->name('bookings.blocks');
            Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        });
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('permission:orders.cancel')->name('orders.cancel');
        Route::middleware('permission:orders.status')->group(function (): void {
            Route::post('/orders/{order}/accept', [OrderController::class, 'accept'])->name('orders.accept');
            Route::put('/orders/{order}/arrival', [OrderController::class, 'arrival'])->name('orders.arrival');
            Route::post('/orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
            Route::post('/waiter-calls/{waiterCall}/handle', [WaiterCallController::class, 'handle'])->name('waiter-calls.handle');
            Route::put('/settings/receiving', [ReceivingController::class, 'update'])->name('receiving.update');
            Route::put('/settings/shop-status', [ShopStatusController::class, 'update'])->name('shop-status.update');
            Route::put('/bookings/{booking}/time', [BookingController::class, 'move'])->name('bookings.move');
            Route::post('/bookings/blocks', [BookingController::class, 'close'])->name('bookings.close');
            Route::delete('/bookings/blocks/{block}', [BookingController::class, 'open'])->name('bookings.open');
        });

        // The status decides which permission: turning a customer away needs orders.cancel (BookingStatus::permission)
        Route::post('/bookings/{booking}/status', [BookingController::class, 'status'])->name('bookings.status');

        Route::get('/settings/receiving', [ReceivingController::class, 'show'])->name('receiving.show');
        Route::get('/settings/shop-status', [ShopStatusController::class, 'show'])->name('shop-status.show');

        Route::middleware('permission:categories.manage')->prefix('categories')->name('categories.')->group(function (): void {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
            Route::put('/{category}/visibility', [CategoryController::class, 'visibility'])->name('visibility');
            Route::post('/{category}/images', [CategoryController::class, 'images'])->name('images');
            Route::delete('/{category}', [CategoryController::class, 'destroy'])->middleware('owner')->name('destroy');
        });

        Route::middleware('permission:products.view')->prefix('products')->name('products.')->group(function (): void {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::get('/categories', [ProductController::class, 'categories'])->name('categories');
            Route::post('/', [ProductController::class, 'store'])->middleware('permission:products.add')->name('store');
            Route::get('/{product}', [ProductController::class, 'show'])->whereNumber('product')->name('show');
            Route::put('/{product}', [ProductController::class, 'update'])->name('update');
            Route::post('/{product}/publish', [ProductController::class, 'publish'])->name('publish');
            Route::put('/{product}/visibility', [ProductController::class, 'visibility'])->middleware('permission:products.hide')->name('visibility');
            Route::delete('/{product}', [ProductController::class, 'destroy'])->middleware('owner')->name('destroy');
            Route::post('/{product}/images', [ProductImageController::class, 'store'])->name('images.store');
            Route::put('/{product}/images', [ProductImageController::class, 'update'])->name('images.update');
            Route::delete('/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('images.destroy');
        });

        Route::middleware('permission:reviews.manage')->prefix('reviews')->name('reviews.')->group(function (): void {
            Route::get('/', [ReviewController::class, 'index'])->name('index');
            Route::post('/{review}/approve', [ReviewController::class, 'approve'])->name('approve');
            Route::post('/{review}/hide', [ReviewController::class, 'hide'])->name('hide');
            Route::put('/{review}/reply', [ReviewController::class, 'reply'])->name('reply');
        });

        // Under /admin because the first app with them (1.4.0) asks there; the admin may let other accounts in
        Route::middleware('permission:messages.manage')->prefix('admin/messages')->name('admin.messages.')->group(function (): void {
            Route::get('/', [ContactMessageController::class, 'index'])->name('index');
            Route::post('/{message}/read', [ContactMessageController::class, 'read'])->name('read');
            Route::put('/{message}/reply', [ContactMessageController::class, 'reply'])->name('reply');
            Route::delete('/{message}', [ContactMessageController::class, 'destroy'])->middleware('owner')->name('destroy');
        });

        Route::get('/sales', SalesController::class)->middleware('permission:sales.view')->name('sales');

        // «لوحة الأدمن»: the owner. The app no longer asks for the password again (BRIEF 8.20); the two unlock routes stay
        // for older builds, which do.
        Route::middleware('owner')->prefix('admin')->name('admin.')->group(function (): void {
            Route::post('/unlock', [UnlockController::class, 'store'])->middleware('throttle:10,1,unlock:')->name('unlock');
            Route::delete('/unlock', [UnlockController::class, 'destroy'])->name('lock');

            Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
            Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
            Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
            Route::put('/accounts/{account}/password', [AccountController::class, 'password'])->name('accounts.password');
            Route::post('/accounts/{account}/disable', [AccountController::class, 'disable'])->name('accounts.disable');
            Route::post('/accounts/{account}/enable', [AccountController::class, 'enable'])->name('accounts.enable');
            Route::get('/changes', ChangeLogController::class)->name('changes');
        });

        Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::delete('/devices', [DeviceController::class, 'destroy'])->name('devices.destroy');
    });
});
