<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminSellerApplicationController;
use App\Http\Controllers\BuyerDashboardController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutPaymentPreviewController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OtpVerificationController;
use App\Http\Controllers\ProductDetailController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSellerController;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\SellerApplicationController;
use App\Http\Controllers\SellerManagementController;
use App\Http\Controllers\SellerProductsController;
use App\Http\Controllers\SellerStoreProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MarketplaceController::class, 'index'])->name('home');
Route::get('/products/{product}', [ProductDetailController::class, 'show'])
    ->whereNumber('product')
    ->name('marketplace.products.show');
Route::get('/sellers/{sellerType}/{sellerProfile}', [PublicSellerController::class, 'show'])
    ->whereIn('sellerType', ['farmer', 'reseller'])
    ->whereNumber('sellerProfile')
    ->name('marketplace.sellers.show');

Route::middleware('guest')->group(function () {
    Route::get('/verify-otp', [OtpVerificationController::class, 'show'])->name('otp.challenge');
    Route::post('/verify-otp', [OtpVerificationController::class, 'verify'])
        ->middleware('throttle:otp-verification')
        ->name('otp.verify');
    Route::post('/verify-otp/resend', [OtpVerificationController::class, 'resend'])
        ->middleware('throttle:otp-resend')
        ->name('otp.resend');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:google-oauth')
        ->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:google-oauth')
        ->name('auth.google.callback');
    Route::get('/auth/google/role-selection', [GoogleAuthController::class, 'showRoleSelection'])
        ->name('auth.google.role-selection');
    Route::post('/auth/google/role-selection', [GoogleAuthController::class, 'storeRoleSelection'])
        ->middleware('throttle:google-oauth')
        ->name('auth.google.role-selection.store');
    Route::post('/auth/google/role-selection/cancel', [GoogleAuthController::class, 'cancelRoleSelection'])
        ->name('auth.google.role-selection.cancel');
});

Route::middleware('auth')->group(function () {
    Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::post('/products/{product}/conversations', [ConversationController::class, 'start'])
        ->whereNumber('product')
        ->middleware('throttle:6,1')
        ->name('conversations.start');
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])
        ->whereNumber('conversation')
        ->name('conversations.show');
    Route::get('/conversations/{conversation}/offers/{offer}', [ConversationController::class, 'showOffer'])
        ->whereNumber('conversation')
        ->whereNumber('offer')
        ->name('conversations.offers.show');
    Route::get('/conversations/{conversation}/offers/{offer}/history', [ConversationController::class, 'offerHistory'])
        ->whereNumber('conversation')
        ->whereNumber('offer')
        ->name('conversations.offers.history');
    Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'storeMessage'])
        ->whereNumber('conversation')
        ->middleware('throttle:10,1')
        ->name('conversations.messages.store');
    Route::post('/conversations/{conversation}/offers', [ConversationController::class, 'storeOffer'])
        ->whereNumber('conversation')
        ->middleware('throttle:10,1')
        ->name('conversations.offers.store');
    Route::post('/conversations/{conversation}/offers/{offer}/respond', [ConversationController::class, 'respondToOffer'])
        ->whereNumber('conversation')
        ->whereNumber('offer')
        ->middleware('throttle:10,1')
        ->name('conversations.offers.respond');
    Route::post('/conversations/{conversation}/offers/{offer}/checkout', [CheckoutController::class, 'startFromAgreement'])
        ->whereNumber('conversation')
        ->whereNumber('offer')
        ->middleware('throttle:6,1')
        ->name('conversations.offers.checkout');

    Route::get('/seller/apply', [SellerApplicationController::class, 'create'])->name('seller.application.create');
    Route::post('/seller/apply', [SellerApplicationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('seller.application.store');
    Route::get('/seller/store-profile', [SellerStoreProfileController::class, 'edit'])
        ->name('seller.store-profile.edit');
    Route::put('/seller/store-profile', [SellerStoreProfileController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('seller.store-profile.update');
    Route::get('/seller/store-profile/contact', [SellerStoreProfileController::class, 'contactEdit'])
        ->name('seller.store-profile.contact.edit');
    Route::post('/seller/store-profile/contact', [SellerStoreProfileController::class, 'requestContactChange'])
        ->middleware('throttle:otp-resend')
        ->name('seller.store-profile.contact.request');
    Route::get('/seller/store-profile/contact/verify', [SellerStoreProfileController::class, 'contactChallenge'])
        ->name('seller.store-profile.contact.challenge');
    Route::post('/seller/store-profile/contact/verify', [SellerStoreProfileController::class, 'verifyContact'])
        ->middleware('throttle:otp-verification')
        ->name('seller.store-profile.contact.verify');
    Route::post('/seller/store-profile/contact/resend', [SellerStoreProfileController::class, 'resendContactCode'])
        ->middleware('throttle:otp-resend')
        ->name('seller.store-profile.contact.resend');
    Route::get('/seller/management', [SellerManagementController::class, 'index'])
        ->name('seller.management.index');
    Route::get('/seller/orders', [CheckoutController::class, 'sellerOrders'])
        ->name('seller.orders.index');
    Route::get('/seller/management/{purchaseRequest}', [SellerManagementController::class, 'show'])
        ->whereNumber('purchaseRequest')
        ->name('seller.management.show');
    Route::post('/seller/management/{purchaseRequest}/status', [SellerManagementController::class, 'updateStatus'])
        ->whereNumber('purchaseRequest')
        ->middleware('throttle:10,1')
        ->name('seller.management.status');

    Route::get('/admin/seller-applications', [AdminSellerApplicationController::class, 'index'])
        ->name('admin.seller-applications.index');
    Route::post('/admin/seller-applications/{sellerType}/{profile}/approve', [AdminSellerApplicationController::class, 'approve'])
        ->whereIn('sellerType', ['farmer', 'reseller'])
        ->whereNumber('profile')
        ->name('admin.seller-applications.approve');
    Route::post('/admin/seller-applications/{sellerType}/{profile}/reject', [AdminSellerApplicationController::class, 'reject'])
        ->whereIn('sellerType', ['farmer', 'reseller'])
        ->whereNumber('profile')
        ->name('admin.seller-applications.reject');
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])
        ->name('admin.dashboard');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/products', [AdminProductController::class, 'index'])
            ->name('products.index');
        Route::get('/products/{product}', [AdminProductController::class, 'show'])
            ->whereNumber('product')
            ->name('products.show');
        Route::post('/products/{product}/approve', [AdminProductController::class, 'approve'])
            ->whereNumber('product')
            ->name('products.approve');
        Route::post('/products/{product}/reject', [AdminProductController::class, 'reject'])
            ->whereNumber('product')
            ->name('products.reject');
    });

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])
        ->middleware('throttle:otp-resend')
        ->name('profile.update');
    Route::post('/profile/roles/buyer', [ProfileController::class, 'addBuyerRole'])
        ->middleware('throttle:6,1')
        ->name('profile.roles.buyer.store');
    Route::get('/profile/contact/verify', [ProfileController::class, 'challenge'])
        ->name('profile.contact.challenge');
    Route::post('/profile/contact/verify', [ProfileController::class, 'verifyContact'])
        ->middleware('throttle:otp-verification')
        ->name('profile.contact.verify');
    Route::post('/profile/contact/resend', [ProfileController::class, 'resendContactCode'])
        ->middleware('throttle:otp-resend')
        ->name('profile.contact.resend');

    Route::get('/seller/products', [SellerProductsController::class, 'index'])->name('seller.products.index');
    Route::get('/seller/products/create', [SellerProductsController::class, 'create'])->name('seller.products.create');
    Route::post('/seller/products', [SellerProductsController::class, 'store'])->name('seller.products.store');
    Route::get('/seller/products/{product}/edit', [SellerProductsController::class, 'edit'])
        ->whereNumber('product')
        ->name('seller.products.edit');
    Route::put('/seller/products/{product}', [SellerProductsController::class, 'update'])
        ->whereNumber('product')
        ->name('seller.products.update');
    Route::post('/seller/products/{product}/republish', [SellerProductsController::class, 'republish'])
        ->whereNumber('product')
        ->name('seller.products.republish');

    Route::get('/dashboard', [BuyerDashboardController::class, 'index'])->name('dashboard');
    Route::put('/dashboard/location', [BuyerDashboardController::class, 'updateLocation'])->name('dashboard.location.update');
    Route::post('/dashboard/assistant', [BuyerDashboardController::class, 'askAssistant'])
        ->middleware('throttle:gemini-assistant')
        ->name('dashboard.assistant');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items/{product}', [CartController::class, 'store'])->name('cart.items.store');
    Route::put('/cart/items/{cartItem}', [CartController::class, 'update'])->whereNumber('cartItem')->name('cart.items.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->whereNumber('cartItem')->name('cart.items.destroy');
    Route::get('/checkouts', [CheckoutController::class, 'buyerIndex'])->name('checkouts.index');
    Route::post('/checkouts/cart', [CheckoutController::class, 'startFromCart'])
        ->middleware('throttle:6,1')
        ->name('checkouts.cart.store');
    Route::get('/checkouts/{checkout}', [CheckoutController::class, 'show'])
        ->whereNumber('checkout')
        ->name('checkouts.show');
    Route::get('/checkouts/{checkout}/payment', [CheckoutController::class, 'payment'])
        ->whereNumber('checkout')
        ->name('checkouts.payment');
    Route::post('/checkouts/{checkout}/pay', [CheckoutController::class, 'pay'])
        ->whereNumber('checkout')
        ->middleware('throttle:6,1')
        ->name('checkouts.pay');
    Route::post('/checkouts/{checkout}/pay/qris', [CheckoutController::class, 'payQris'])
        ->whereNumber('checkout')
        ->middleware('throttle:6,1')
        ->name('checkouts.pay.qris');
    Route::get('/checkouts/{checkout}/status', [CheckoutController::class, 'status'])
        ->whereNumber('checkout')
        ->name('checkouts.status');
    Route::get('/checkouts/{checkout}/status.json', [CheckoutController::class, 'statusJson'])
        ->whereNumber('checkout')
        ->middleware('throttle:checkout-status')
        ->name('checkouts.status.json');
    Route::post('/checkouts/{checkout}/status/check', [CheckoutController::class, 'checkStatus'])
        ->whereNumber('checkout')
        ->middleware('throttle:6,1')
        ->name('checkouts.status.check');
    Route::get('/checkouts/{checkout}/receipt', [CheckoutController::class, 'receipt'])
        ->whereNumber('checkout')
        ->name('checkouts.receipt');
    Route::post('/checkouts/{checkout}/orders/{order}/shipping', [CheckoutController::class, 'confirmShipping'])
        ->whereNumber('checkout')
        ->whereNumber('order')
        ->middleware('throttle:10,1')
        ->name('checkouts.shipping.confirm');
    Route::post('/cart/purchase-requests', [PurchaseRequestController::class, 'storeFromCart'])
        ->middleware('throttle:6,1')
        ->name('cart.purchase-requests.store');
    Route::get('/purchase-requests', [PurchaseRequestController::class, 'index'])
        ->name('purchase-requests.index');
    Route::get('/purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'show'])
        ->whereNumber('purchaseRequest')
        ->name('purchase-requests.show');
    Route::post('/purchase-requests/{purchaseRequest}/cancel', [PurchaseRequestController::class, 'cancel'])
        ->whereNumber('purchaseRequest')
        ->middleware('throttle:6,1')
        ->name('purchase-requests.cancel');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
    Route::patch('/notifications/{notificationId}/read', [NotificationController::class, 'markAsRead'])
        ->whereUuid('notificationId')
        ->name('notifications.read');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/design-preview/checkout', [CheckoutPaymentPreviewController::class, 'checkout'])
        ->name('design-preview.checkout');
    Route::get('/design-preview/payment', [CheckoutPaymentPreviewController::class, 'payment'])
        ->name('design-preview.payment');
    Route::get('/design-preview/payment/instruction', [CheckoutPaymentPreviewController::class, 'instruction'])
        ->name('design-preview.payment.instruction');
}
