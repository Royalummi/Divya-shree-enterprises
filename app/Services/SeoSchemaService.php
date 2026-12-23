<?php

namespace App\Services;

use App\Enums\ConditionGrade;
use App\Enums\ProductType;
use App\Models\Product;

class SeoSchemaService
{
    /**
     * Global store + WebSite SearchAction JSON-LD for GEO/AIO entity recognition.
     *
     * @return array<int, array<string, mixed>>
     */
    public function homeSchemas(): array
    {
        $storeName = (string) config('store.name', 'Divya Shree Enterprises');
        $storeUrl = rtrim((string) url('/'), '/');

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'ElectronicsStore',
                'name' => $storeName,
                'url' => $storeUrl,
                'image' => asset('images/brand/dse-tech-logo.jpg'),
                'telephone' => (string) config('store.phone', '+91 98765 43210'),
                'email' => (string) config('store.email', 'support@divyashree.local'),
                'priceRange' => '₹₹',
                'currenciesAccepted' => 'INR',
                'paymentAccepted' => 'UPI, Credit Card, Debit Card, NetBanking (Razorpay Prepaid)',
                'areaServed' => [
                    '@type' => 'Country',
                    'name' => 'India',
                ],
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => (string) config('store.address', 'Bengaluru, Karnataka, India'),
                    'addressLocality' => 'Bengaluru',
                    'addressRegion' => (string) config('store.state', 'Karnataka'),
                    'addressCountry' => 'IN',
                ],
                'description' => '32-point hardware inspected used smartphones, technician-certified repaired phones with disclosed repair logs, and OEM/original-pull mobile spare components with GST tax invoices.',
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $storeName,
                'url' => $storeUrl,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $storeUrl.'/products?search={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            $this->homeFaqSchema(),
        ];
    }

    /**
     * Answer-Engine Optimization (AEO) FAQPage schema aligned 1-to-1 with visible FAQs.
     *
     * @return array<string, mixed>
     */
    public function homeFaqSchema(): array
    {
        $entities = [];
        foreach ($this->homeFaqItems() as $faq) {
            $entities[] = [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer'],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /**
     * Canonical AEO questions & verified factual answers rendered cleanly on Home.
     *
     * @return array<int, array{id: string, question: string, answer: string}>
     */
    public function homeFaqItems(): array
    {
        return [
            [
                'id' => 'gst-payments',
                'question' => 'Does Divya Shree Enterprises issue GST tax invoices and what payment methods are supported?',
                'answer' => 'Yes. All prepaid online orders via Razorpay (UPI, Credit/Debit Cards, and NetBanking) include an instant downloadable GST-compliant PDF invoice showing HSN codes, CGST+SGST for Karnataka or IGST for inter-state deliveries, and optional buyer B2B GSTIN.',
            ],
            [
                'id' => 'qc-warranty',
                'question' => 'What checks are included in the 32-point hardware QC and warranty coverage?',
                'answer' => 'Every smartphone is bench-tested across 32 hardware points including display touch/True Tone, biometrics, cameras, microphones, 5G/4G cellular bands, charging IC, and verified battery health percentage. Certified devices carry up to 90 days of workshop warranty.',
            ],
            [
                'id' => 'grading-spares',
                'question' => 'How are used phones, repaired handsets, and OEM spare parts graded?',
                'answer' => 'Used phones are transparently listed as Mint (88%+ battery, clean glass), Good (85%+ battery, light everyday wear), or Fair. Repaired devices carry full technician replacement logs, while spare parts specify OEM Service Pack, Original Pull, or Grade A+ compatibility.',
            ],
            [
                'id' => 'order-tracking',
                'question' => 'How can customers track an order or request a bulk spare-parts quote?',
                'answer' => 'Customers can track any prepaid order using their Order Number and 10-digit mobile number on the Track Order page, or add multiple phones and spare parts to the Cart to either pay immediately via Razorpay or submit a combined quote request.',
            ],
        ];
    }

    /**
     * Rich Product + Offer + BreadcrumbList JSON-LD for PDP SEO/GEO.
     *
     * @return array<int, array<string, mixed>>
     */
    public function productSchemas(Product $product): array
    {
        $imageUrls = $product->images->map(fn ($img) => $img->url())->values()->all();
        if ($imageUrls === [] && $product->primaryImage) {
            $imageUrls[] = $product->primaryImage->url();
        }

        $conditionUrl = 'https://schema.org/UsedCondition';
        if ($product->product_type === ProductType::RepairedPhone || $product->phoneSpec?->condition_grade === ConditionGrade::Refurbished) {
            $conditionUrl = 'https://schema.org/RefurbishedCondition';
        } elseif ($product->product_type === ProductType::Component) {
            $conditionUrl = 'https://schema.org/NewCondition';
        }

        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'sku' => $product->sku,
            'mpn' => $product->componentSpec?->part_number ?: $product->sku,
            'category' => $product->category?->name ?? $product->product_type->label(),
            'description' => $product->short_description ?: ($product->description ?: $product->name.' — bench tested by Divya Shree Enterprises.'),
            'brand' => [
                '@type' => 'Brand',
                'name' => $product->brand?->name ?? 'Generic',
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => route('products.show', $product),
                'priceCurrency' => 'INR',
                'price' => number_format((float) $product->price, 2, '.', ''),
                'itemCondition' => $conditionUrl,
                'availability' => $product->isInStock()
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => (string) config('store.name', 'Divya Shree Enterprises'),
                ],
            ],
        ];

        if ($imageUrls !== []) {
            $productSchema['image'] = $imageUrls;
        }

        $approvedReviews = $product->relationLoaded('approvedReviews')
            ? $product->approvedReviews
            : $product->approvedReviews()->get();

        if ($approvedReviews->isNotEmpty()) {
            $productSchema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => number_format((float) $approvedReviews->avg('rating'), 1, '.', ''),
                'reviewCount' => $approvedReviews->count(),
            ];
        }

        $breadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => route('home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $product->category?->name ?? 'Catalog',
                    'item' => $product->category ? route('products.category', $product->category) : route('products.index'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $product->name,
                    'item' => route('products.show', $product),
                ],
            ],
        ];

        return [$productSchema, $breadcrumbs];
    }
}
