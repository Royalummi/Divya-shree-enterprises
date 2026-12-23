<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Enums\RepairTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\RepairTicket;
use App\Services\InventoryDepthService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly InventoryDepthService $inventoryDepth,
    ) {}

    public function __invoke(): View
    {
        $lowStockProducts = $this->inventoryDepth->lowStockProducts(6);

        $stats = [
            'active_products' => Product::active()->count(),
            'used_phones' => Product::active()->where('product_type', ProductType::UsedPhone->value)->count(),
            'repaired_phones' => Product::active()->where('product_type', ProductType::RepairedPhone->value)->count(),
            'components' => Product::active()->where('product_type', ProductType::Component->value)->count(),
            'paid_orders' => Order::where('payment_status', PaymentStatus::Paid->value)->count(),
            'orders_to_ship' => Order::where('payment_status', PaymentStatus::Paid->value)
                ->whereIn('order_status', [OrderStatus::Confirmed->value, OrderStatus::Packed->value])
                ->count(),
            'paid_revenue' => (float) Order::where('payment_status', PaymentStatus::Paid->value)->sum('grand_total'),
            'open_repairs' => RepairTicket::whereNotIn('status', [
                RepairTicketStatus::Delivered->value,
                RepairTicketStatus::Cancelled->value,
            ])->count(),
            'low_stock_count' => Product::active()->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
            'total_enquiries' => Enquiry::count(),
            'new_enquiries' => Enquiry::where('status', EnquiryStatus::New->value)->count(),
            'quoted_enquiries' => Enquiry::where('status', EnquiryStatus::Quoted->value)->count(),
            'weekly_enquiries' => Enquiry::where('created_at', '>=', now()->subDays(7))->count(),
        ];

        $recentOrders = Order::query()
            ->withCount('items')
            ->latest('id')
            ->take(5)
            ->get();

        $recentEnquiries = Enquiry::query()
            ->withCount('items')
            ->latest('id')
            ->take(6)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentOrders', 'recentEnquiries', 'lowStockProducts'));
    }
}
