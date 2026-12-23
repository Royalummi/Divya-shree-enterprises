<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\SeoSchemaService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly SeoSchemaService $seoSchema,
    ) {}

    public function __invoke(): View
    {
        $eager = ['brand', 'category', 'primaryImage', 'phoneSpec', 'componentSpec'];

        $featuredProducts = Product::query()
            ->active()
            ->featured()
            ->with($eager)
            ->latest('id')
            ->take(6)
            ->get();

        $usedPhones = Product::query()
            ->active()
            ->where('product_type', ProductType::UsedPhone->value)
            ->with($eager)
            ->latest('id')
            ->take(4)
            ->get();

        $repairedPhones = Product::query()
            ->active()
            ->where('product_type', ProductType::RepairedPhone->value)
            ->with($eager)
            ->latest('id')
            ->take(4)
            ->get();

        $components = Product::query()
            ->active()
            ->where('product_type', ProductType::Component->value)
            ->with($eager)
            ->latest('id')
            ->take(4)
            ->get();

        $typeCounts = [
            'used_phone' => Product::active()->where('product_type', ProductType::UsedPhone->value)->count(),
            'repaired_phone' => Product::active()->where('product_type', ProductType::RepairedPhone->value)->count(),
            'component' => Product::active()->where('product_type', ProductType::Component->value)->count(),
        ];

        $brands = Brand::active()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->get();
        $categories = Category::active()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->with(['products' => fn ($q) => $q->active()->with('primaryImage')->latest('id')])
            ->orderBy('product_type')
            ->orderBy('name')
            ->get();
        $faqItems = $this->seoSchema->homeFaqItems();
        $schemas = $this->seoSchema->homeSchemas();

        return view('storefront.home', compact(
            'featuredProducts',
            'usedPhones',
            'repairedPhones',
            'components',
            'typeCounts',
            'brands',
            'categories',
            'faqItems',
            'schemas',
        ));
    }
}
