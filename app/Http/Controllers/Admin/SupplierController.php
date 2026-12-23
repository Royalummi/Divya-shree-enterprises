<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePurchaseLogRequest;
use App\Http\Requests\Admin\StoreSupplierRequest;
use App\Models\Product;
use App\Models\PurchaseLog;
use App\Models\Supplier;
use App\Services\InventoryDepthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(
        private readonly InventoryDepthService $inventoryDepth,
    ) {}

    public function index(): View
    {
        $suppliers = Supplier::query()->withCount('purchaseLogs')->orderBy('name')->get();
        $products = Product::query()->orderBy('name')->get(['id', 'name', 'sku', 'stock_quantity', 'low_stock_threshold']);
        $lowStockProducts = $this->inventoryDepth->lowStockProducts(12);
        $recentPurchases = PurchaseLog::query()
            ->with(['supplier', 'product', 'recordedBy'])
            ->latest('id')
            ->take(15)
            ->get();

        return view('admin.suppliers.index', compact(
            'suppliers',
            'products',
            'lowStockProducts',
            'recentPurchases'
        ));
    }

    public function storeSupplier(StoreSupplierRequest $request): RedirectResponse
    {
        Supplier::create($request->validated());

        return redirect()
            ->route('admin.suppliers.index')
            ->with('admin_status', 'Supplier saved to directory.');
    }

    public function storePurchase(StorePurchaseLogRequest $request): RedirectResponse
    {
        $purchase = $this->inventoryDepth->recordPurchase($request->validated(), $request->user());

        return redirect()
            ->route('admin.suppliers.index')
            ->with('admin_status', "Purchase logged (+{$purchase->quantity} stock added).");
    }
}
