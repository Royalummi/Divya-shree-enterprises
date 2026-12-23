<?php

namespace App\Services;

use App\Enums\EnquiryStatus;
use App\Enums\GstType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RepairTicketStatus;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductReview;
use App\Models\RepairTicket;

class AnalyticsService
{
    /**
     * Compile sales, GST, conversion funnel, top-product, and notification analytics safely without raw SQL interpolation.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $paidOrdersQuery = Order::query()->where('payment_status', PaymentStatus::Paid->value);

        $paidCount = (clone $paidOrdersQuery)->count();
        $totalRevenue = round((float) (clone $paidOrdersQuery)->sum('grand_total'), 2);
        $revenue30d = round((float) (clone $paidOrdersQuery)->where('created_at', '>=', now()->subDays(30))->sum('grand_total'), 2);
        $revenue7d = round((float) (clone $paidOrdersQuery)->where('created_at', '>=', now()->subDays(7))->sum('grand_total'), 2);
        $aov = $paidCount > 0 ? round($totalRevenue / $paidCount, 2) : 0.0;

        $totalOrders = Order::count();
        $deliveredOrders = Order::where('order_status', OrderStatus::Delivered->value)->count();
        $orderConversionRate = $totalOrders > 0 ? round(($paidCount / $totalOrders) * 100, 1) : 0.0;

        $totalEnquiries = Enquiry::count();
        $quotedEnquiries = Enquiry::whereIn('status', [EnquiryStatus::Quoted->value, EnquiryStatus::Closed->value])->count();
        $enquiryQuoteRate = $totalEnquiries > 0 ? round(($quotedEnquiries / $totalEnquiries) * 100, 1) : 0.0;

        $totalRepairs = RepairTicket::count();
        $completedRepairs = RepairTicket::whereIn('status', [
            RepairTicketStatus::ReadyForPickup->value,
            RepairTicketStatus::Delivered->value,
        ])->count();

        $cgstSgstTotal = round((float) Invoice::where('gst_type', GstType::CgstSgst->value)->sum('cgst_amount')
            + (float) Invoice::where('gst_type', GstType::CgstSgst->value)->sum('sgst_amount'), 2);
        $igstTotal = round((float) Invoice::where('gst_type', GstType::Igst->value)->sum('igst_amount'), 2);

        $topProducts = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('payment_status', PaymentStatus::Paid->value))
            ->get(['product_sku_snapshot', 'product_name_snapshot', 'quantity', 'line_total'])
            ->groupBy('product_sku_snapshot')
            ->map(function ($group) {
                $first = $group->first();

                return (object) [
                    'product_sku_snapshot' => $first->product_sku_snapshot,
                    'product_name_snapshot' => $first->product_name_snapshot,
                    'units_sold' => (int) $group->sum('quantity'),
                    'gross_revenue' => round((float) $group->sum('line_total'), 2),
                ];
            })
            ->sortByDesc('gross_revenue')
            ->take(8)
            ->values();

        $notificationsByStatus = [
            'sent' => NotificationLog::where('status', 'sent')->count(),
            'skipped' => NotificationLog::where('status', 'skipped')->count(),
            'failed' => NotificationLog::where('status', 'failed')->count(),
        ];

        $recentNotifications = NotificationLog::query()->latest('id')->take(12)->get();

        $reviewStats = [
            'total' => ProductReview::count(),
            'approved' => ProductReview::where('is_approved', true)->count(),
            'avg_rating' => round((float) (ProductReview::where('is_approved', true)->avg('rating') ?? 0), 2),
        ];

        return compact(
            'paidCount',
            'totalRevenue',
            'revenue30d',
            'revenue7d',
            'aov',
            'totalOrders',
            'deliveredOrders',
            'orderConversionRate',
            'totalEnquiries',
            'quotedEnquiries',
            'enquiryQuoteRate',
            'totalRepairs',
            'completedRepairs',
            'cgstSgstTotal',
            'igstTotal',
            'topProducts',
            'notificationsByStatus',
            'recentNotifications',
            'reviewStats'
        );
    }
}
