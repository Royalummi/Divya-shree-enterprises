<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ComponentType;
use App\Enums\ConditionGrade;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ProductFilterRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Wishlist;
use App\Services\SeoSchemaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly SeoSchemaService $seoSchema,
    ) {}

    public function index(ProductFilterRequest $request): View
    {
        $filters = $request->safeFilters();
        $hasActiveFilter = filled($filters['search'])
            || filled($filters['brand'])
            || filled($filters['condition_grade'])
            || filled($filters['component_type'])
            || filled($filters['price_min'])
            || filled($filters['price_max'])
            || (bool) $filters['in_stock'];

        $products = Product::query()
            ->active()
            ->with(['brand', 'category', 'primaryImage', 'phoneSpec', 'componentSpec'])
            ->filter($filters)
            ->sorted($filters['sort'])
            ->paginate(12)
            ->withQueryString();

        return view('storefront.products.index', [
            'products' => $products,
            'filters' => $filters,
            'activeCategory' => null,
            'canonicalUrl' => route('products.index'),
            'robotsDirective' => $hasActiveFilter ? 'noindex, follow' : 'index, follow',
            ...$this->catalogFilterOptions(),
        ]);
    }

    public function category(Category $category, ProductFilterRequest $request): View
    {
        abort_unless($category->is_active, 404);

        $filters = $request->safeFilters();
        $filters['category'] = $category->slug;
        if (empty($filters['product_type'])) {
            $filters['product_type'] = $category->product_type->value;
        }

        $products = Product::query()
            ->active()
            ->with(['brand', 'category', 'primaryImage', 'phoneSpec', 'componentSpec'])
            ->filter($filters)
            ->sorted($filters['sort'])
            ->paginate(12)
            ->withQueryString();

        return view('storefront.products.index', [
            'products' => $products,
            'filters' => $filters,
            'activeCategory' => $category,
            'canonicalUrl' => route('products.category', $category),
            'robotsDirective' => (filled($filters['search']) || filled($filters['brand']) || (bool) $filters['in_stock']) ? 'noindex, follow' : 'index, follow',
            ...$this->catalogFilterOptions(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function catalogFilterOptions(): array
    {
        return [
            'brands' => Brand::active()->orderBy('name')->get(),
            'categories' => Category::active()
                ->withCount(['products' => fn ($q) => $q->active()])
                ->orderBy('product_type')
                ->orderBy('name')
                ->get(),
            'productTypes' => ProductType::cases(),
            'conditionGrades' => ConditionGrade::cases(),
            'componentTypes' => ComponentType::cases(),
        ];
    }

    public function show(Request $request, Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['brand', 'category', 'images', 'phoneSpec', 'componentSpec', 'bulkPricingTiers', 'approvedReviews.user']);

        $user = $request->user();
        $isWishlisted = $user
            ? Wishlist::query()->where('user_id', $user->id)->where('product_id', $product->id)->exists()
            : false;

        $canReview = $user
            ? Order::query()
                ->where('user_id', $user->id)
                ->where('payment_status', PaymentStatus::Paid->value)
                ->where('order_status', '!=', OrderStatus::Cancelled->value)
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->exists()
            : false;

        $existingReview = $user
            ? $product->reviews()->where('user_id', $user->id)->first()
            : null;

        $relatedProducts = Product::query()
            ->active()
            ->where('id', '!=', $product->id)
            ->where(function ($q) use ($product): void {
                $q->where('category_id', $product->category_id)
                    ->orWhere('product_type', $product->product_type->value);
            })
            ->with(['brand', 'category', 'primaryImage', 'phoneSpec', 'componentSpec'])
            ->latest('id')
            ->take(4)
            ->get();

        return view('storefront.products.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'isWishlisted' => $isWishlisted,
            'canReview' => $canReview,
            'existingReview' => $existingReview,
            'schemas' => $this->seoSchema->productSchemas($product),
        ]);
    }
}
