<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComponentQualityGrade;
use App\Enums\ComponentType;
use App\Enums\ConditionGrade;
use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBulkPricingTierRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Brand;
use App\Models\BulkPricingTier;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductCatalogService;
use App\Services\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalogService,
        private readonly ProductImageService $imageService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $typeFilter = ProductType::tryFrom((string) $request->query('product_type', ''));

        $products = Product::query()
            ->with(['brand', 'category', 'primaryImage'])
            ->when($typeFilter, fn ($q, ProductType $t) => $q->where('product_type', $t->value))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'search' => $search,
            'typeFilter' => $typeFilter,
            'productTypes' => ProductType::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product([
            'product_type' => ProductType::UsedPhone,
            'stock_quantity' => 1,
            'warranty_days' => 30,
            'hsn_code' => '85171300',
            'gst_rate' => (float) config('store.default_gst_rate', 18.00),
            'allow_direct_checkout' => true,
            'is_active' => true,
        ])));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->catalogService->create(
            $request->validated(),
            $request->file('images', [])
        );

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('admin_status', "Product {$product->name} created successfully.");
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'phoneSpec', 'componentSpec', 'bulkPricingTiers']);

        return view('admin.products.form', $this->formData($product));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->catalogService->update(
            $product,
            $request->validated(),
            $request->file('images', [])
        );

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('admin_status', "Product {$product->name} updated successfully.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('admin_status', 'Product archived.');
    }

    public function setPrimaryImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        DB::transaction(function () use ($product, $image): void {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return back()->with('admin_status', 'Primary image updated.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $this->imageService->deleteImage($image);

        return back()->with('admin_status', 'Product image removed.');
    }

    public function storeBulkTier(StoreBulkPricingTierRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        BulkPricingTier::updateOrCreate(
            [
                'product_id' => $product->id,
                'min_quantity' => (int) $validated['min_quantity'],
            ],
            [
                'unit_price' => $validated['unit_price'],
            ]
        );

        return back()->with('admin_status', 'Bulk B2B pricing tier saved.');
    }

    public function destroyBulkTier(Product $product, BulkPricingTier $tier): RedirectResponse
    {
        abort_unless($tier->product_id === $product->id, 404);

        $tier->delete();

        return back()->with('admin_status', 'Bulk B2B pricing tier removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'brands' => Brand::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'productTypes' => ProductType::cases(),
            'conditionGrades' => ConditionGrade::cases(),
            'componentTypes' => ComponentType::cases(),
            'qualityGrades' => ComponentQualityGrade::cases(),
        ];
    }
}
