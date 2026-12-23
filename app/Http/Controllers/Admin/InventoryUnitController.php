<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InventoryUnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInventoryUnitRequest;
use App\Http\Requests\Admin\UpdateInventoryUnitStatusRequest;
use App\Models\InventoryUnit;
use App\Models\Product;
use App\Services\InventoryDepthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryUnitController extends Controller
{
    public function __construct(
        private readonly InventoryDepthService $inventoryDepth,
    ) {}

    public function index(Request $request): View
    {
        $this->inventoryDepth->releaseExpiredReservations();

        $statusFilter = InventoryUnitStatus::tryFrom((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $units = InventoryUnit::query()
            ->with(['product.brand', 'order'])
            ->when($statusFilter, fn ($q, InventoryUnitStatus $s) => $q->where('status', $s->value))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(fn ($sub) => $sub
                    ->where('imei_number', 'like', $term)
                    ->orWhere('serial_number', 'like', $term));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $products = Product::query()->active()->orderBy('name')->get(['id', 'name', 'sku']);

        return view('admin.inventory-units.index', [
            'units' => $units,
            'products' => $products,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statuses' => InventoryUnitStatus::cases(),
        ]);
    }

    public function store(StoreInventoryUnitRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['status'] = $data['status'] ?? InventoryUnitStatus::Available->value;

        InventoryUnit::create($data);

        return redirect()
            ->route('admin.inventory-units.index')
            ->with('admin_status', 'Serialized unit added to inventory tracking.');
    }

    public function updateStatus(UpdateInventoryUnitStatusRequest $request, InventoryUnit $inventoryUnit): RedirectResponse
    {
        $validated = $request->validated();

        $inventoryUnit->update([
            'status' => $validated['status'],
            'reserved_until' => null,
        ]);

        return back()->with('admin_status', 'Unit status updated.');
    }
}
