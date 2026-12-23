<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\InventoryUnitController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RepairTicketController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('analytics', AnalyticsController::class)->name('analytics');

Route::resource('brands', BrandController::class)->except('show');
Route::resource('categories', CategoryController::class)->except('show');
Route::resource('products', ProductController::class)->except('show');
Route::post('products/{product}/bulk-tiers', [ProductController::class, 'storeBulkTier'])->name('products.bulk-tiers.store');
Route::delete('products/{product}/bulk-tiers/{tier}', [ProductController::class, 'destroyBulkTier'])->name('products.bulk-tiers.destroy');
Route::patch('products/{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])
    ->name('products.images.primary');
Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])
    ->name('products.images.destroy');

Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
Route::get('enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
Route::patch('enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');

Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::patch('orders/{order}', [OrderController::class, 'update'])->name('orders.update');

Route::get('repairs', [RepairTicketController::class, 'index'])->name('repairs.index');
Route::get('repairs/{repairTicket}', [RepairTicketController::class, 'show'])->name('repairs.show');
Route::patch('repairs/{repairTicket}', [RepairTicketController::class, 'update'])->name('repairs.update');

Route::get('inventory-units', [InventoryUnitController::class, 'index'])->name('inventory-units.index');
Route::post('inventory-units', [InventoryUnitController::class, 'store'])->name('inventory-units.store');
Route::patch('inventory-units/{inventoryUnit}/status', [InventoryUnitController::class, 'updateStatus'])->name('inventory-units.status');

Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
Route::post('suppliers', [SupplierController::class, 'storeSupplier'])->name('suppliers.store');
Route::post('suppliers/purchases', [SupplierController::class, 'storePurchase'])->name('suppliers.purchases.store');

Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
Route::patch('reviews/{review}/toggle', [ReviewController::class, 'toggleApproval'])->name('reviews.toggle');
Route::delete('reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
