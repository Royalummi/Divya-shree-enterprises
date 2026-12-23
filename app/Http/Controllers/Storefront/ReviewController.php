<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreProductReviewRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(StoreProductReviewRequest $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $user = $request->user();

        $verifiedOrder = Order::query()
            ->where('user_id', $user->id)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where('order_status', '!=', OrderStatus::Cancelled->value)
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->latest('id')
            ->first();

        if (! $verifiedOrder) {
            return back()->with('review_error', 'Only customers with a paid order for this item can post a verified review.');
        }

        $validated = $request->validated();

        ProductReview::updateOrCreate(
            [
                'product_id' => $product->id,
                'user_id' => $user->id,
            ],
            [
                'order_id' => $verifiedOrder->id,
                'rating' => (int) $validated['rating'],
                'title' => trim((string) $validated['title']),
                'comment' => trim((string) $validated['comment']),
                'is_verified_purchase' => true,
                'is_approved' => true,
            ]
        );

        return back()->with('review_status', 'Thank you! Your verified buyer review has been published.');
    }
}
