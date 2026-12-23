<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Storefront\AccountEnquiryController;
use App\Http\Controllers\Storefront\AccountOrderController;
use App\Http\Controllers\Storefront\AccountRepairController;
use App\Http\Controllers\Storefront\AddressController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\EnquiryCartController;
use App\Http\Controllers\Storefront\EnquiryController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\InvoiceController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\RepairServiceController;
use App\Http\Controllers\Storefront\ReviewController;
use App\Http\Controllers\Storefront\SeoController;
use App\Http\Controllers\Storefront\TrackEnquiryController;
use App\Http\Controllers\Storefront\TrackOrderController;
use App\Http\Controllers\Storefront\WishlistController;
use App\Http\Controllers\Webhooks\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/llms.txt', [SeoController::class, 'llmsTxt'])->name('seo.llms');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/category/{category:slug}', [ProductController::class, 'category'])->name('products.category');
});

Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('/cart', [EnquiryCartController::class, 'index'])->name('cart.index');
Route::get('/enquiry-cart', [EnquiryCartController::class, 'index'])->name('enquiry-cart.index');
Route::post('/enquiry-cart/items', [EnquiryCartController::class, 'store'])->name('enquiry-cart.store');
Route::patch('/enquiry-cart/items/{item}', [EnquiryCartController::class, 'update'])->name('enquiry-cart.update');
Route::delete('/enquiry-cart/items/{item}', [EnquiryCartController::class, 'destroy'])->name('enquiry-cart.destroy');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::get('/checkout/payment/{orderNumber}', [CheckoutController::class, 'payment'])->name('checkout.payment');
Route::get('/checkout/confirmation/{orderNumber}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/products/{product:slug}/enquire', [EnquiryController::class, 'storeSingle'])->name('enquiries.store-single');
    Route::post('/enquiry-cart/submit', [EnquiryController::class, 'storeFromCart'])->name('enquiries.store-cart');
    Route::post('/checkout/place-order', [CheckoutController::class, 'placeOrder'])->name('checkout.place-order');
    Route::post('/checkout/payment/{orderNumber}/verify', [CheckoutController::class, 'verifyRazorpay'])->name('checkout.razorpay.verify');
});

Route::get('/enquiries/confirmation/{referenceNumber}', [EnquiryController::class, 'confirmation'])->name('enquiries.confirmation');

Route::get('/track-enquiry', [TrackEnquiryController::class, 'create'])->name('track-enquiry.create');
Route::post('/track-enquiry', [TrackEnquiryController::class, 'lookup'])
    ->middleware('throttle:5,1')
    ->name('track-enquiry.lookup');

Route::get('/track-order', [TrackOrderController::class, 'create'])->name('track-order.create');
Route::post('/track-order', [TrackOrderController::class, 'lookup'])
    ->middleware('throttle:5,1')
    ->name('track-order.lookup');

Route::get('/repair-service', [RepairServiceController::class, 'create'])->name('repairs.create');
Route::post('/repair-service', [RepairServiceController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('repairs.store');
Route::get('/repair-service/confirmation/{ticketNumber}', [RepairServiceController::class, 'confirmation'])->name('repairs.confirmation');
Route::get('/track-repair', [RepairServiceController::class, 'trackForm'])->name('track-repair.create');
Route::post('/track-repair', [RepairServiceController::class, 'trackLookup'])
    ->middleware('throttle:5,1')
    ->name('track-repair.lookup');

Route::get('/orders/{order}/invoice', [InvoiceController::class, 'download'])->name('orders.invoice');
Route::post('/webhooks/payments/razorpay', RazorpayWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('webhooks.razorpay');

Route::get('/about', [PageController::class, 'about'])->name('pages.about');
Route::get('/warranty-policy', [PageController::class, 'warrantyPolicy'])->name('pages.warranty');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/account/enquiries', [AccountEnquiryController::class, 'index'])->name('account.enquiries.index');
    Route::get('/account/enquiries/{enquiry}', [AccountEnquiryController::class, 'show'])->name('account.enquiries.show');

    Route::get('/account/orders', [AccountOrderController::class, 'index'])->name('account.orders.index');
    Route::get('/account/orders/{order}', [AccountOrderController::class, 'show'])->name('account.orders.show');

    Route::get('/account/repairs', [AccountRepairController::class, 'index'])->name('account.repairs.index');
    Route::get('/account/repairs/{repairTicket}', [AccountRepairController::class, 'show'])->name('account.repairs.show');

    Route::get('/account/wishlist', [WishlistController::class, 'index'])->name('account.wishlist.index');
    Route::post('/account/wishlist/{product}', [WishlistController::class, 'toggle'])->name('account.wishlist.toggle');
    Route::delete('/account/wishlist/{wishlist}', [WishlistController::class, 'destroy'])->name('account.wishlist.destroy');

    Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('products.reviews.store');

    Route::get('/account/addresses', [AddressController::class, 'index'])->name('account.addresses.index');
    Route::post('/account/addresses', [AddressController::class, 'store'])->name('account.addresses.store');
    Route::patch('/account/addresses/{address}', [AddressController::class, 'update'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AddressController::class, 'destroy'])->name('account.addresses.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
