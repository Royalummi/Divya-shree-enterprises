<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        $reviews = ProductReview::query()
            ->with(['product', 'user', 'order'])
            ->latest('id')
            ->paginate(20);

        return view('admin.reviews.index', compact('reviews'));
    }

    public function toggleApproval(ProductReview $review): RedirectResponse
    {
        $review->update(['is_approved' => ! $review->is_approved]);

        return back()->with('admin_status', 'Review visibility updated.');
    }

    public function destroy(ProductReview $review): RedirectResponse
    {
        $review->delete();

        return back()->with('admin_status', 'Review deleted.');
    }
}
