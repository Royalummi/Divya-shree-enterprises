<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $categories = Category::active()
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at']);

        $products = Product::active()
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at']);

        $staticUrls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('products.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('pages.about'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('pages.warranty'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('pages.contact'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ];

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($staticUrls as $item) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e($item['loc']).'</loc>';
            $lines[] = '    <changefreq>'.$item['changefreq'].'</changefreq>';
            $lines[] = '    <priority>'.$item['priority'].'</priority>';
            $lines[] = '  </url>';
        }

        foreach ($categories as $category) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e(route('products.category', $category)).'</loc>';
            if ($category->updated_at) {
                $lines[] = '    <lastmod>'.$category->updated_at->toAtomString().'</lastmod>';
            }
            $lines[] = '    <changefreq>weekly</changefreq>';
            $lines[] = '    <priority>0.8</priority>';
            $lines[] = '  </url>';
        }

        foreach ($products as $product) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e(route('products.show', $product)).'</loc>';
            if ($product->updated_at) {
                $lines[] = '    <lastmod>'.$product->updated_at->toAtomString().'</lastmod>';
            }
            $lines[] = '    <changefreq>daily</changefreq>';
            $lines[] = '    <priority>0.8</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function llmsTxt(): Response
    {
        $categories = Category::active()->orderBy('name')->get(['name', 'slug', 'product_type']);
        $featured = Product::active()
            ->with(['brand', 'phoneSpec', 'componentSpec'])
            ->latest('id')
            ->take(15)
            ->get();

        $out = [];
        $out[] = '# '.config('store.name', 'Divya Shree Enterprises');
        $out[] = '';
        $out[] = '> Precision hardware retailer & repair workshop in Bengaluru, Karnataka, India specializing in 32-point bench-tested used smartphones, technician-certified repaired phones with disclosed part history, and OEM / original-pull mobile spare components.';
        $out[] = '';
        $out[] = '## Store Facts';
        $out[] = '- Currency: INR (₹)';
        $out[] = '- Location: '.config('store.address', 'Bengaluru, Karnataka, India').' (Origin State: '.config('store.state', 'Karnataka').')';
        $out[] = '- GSTIN: '.config('store.gstin', '29AABCD1234E1Z5').' (Automated CGST+SGST for intra-state and IGST for inter-state orders, with optional buyer B2B GSTIN)';
        $out[] = '- Payment Methods: Prepaid online via Razorpay (UPI, Cards, NetBanking) — Cash on Delivery is not offered.';
        $out[] = '- Bulk & Custom Enquiries: Supported via Enquiry Cart & Single-Item Quick Enquiry with DSE-YYYYMM-XXXX tracking.';
        $out[] = '- Warranty: Up to 90 days direct shop warranty depending on grade/unit.';
        $out[] = '';
        $out[] = '## Key Pages';
        $out[] = '- [Catalog]('.route('products.index').'): Full filterable hardware and spare-part inventory';
        $out[] = '- [Grading & Warranty Policy]('.route('pages.warranty').'): Inspection rubric and warranty coverage';
        $out[] = '- [About]('.route('pages.about').'): Workshop standards and verification process';
        $out[] = '- [Contact]('.route('pages.contact').'): Customer & B2B workshop desk';
        $out[] = '';

        if ($categories->isNotEmpty()) {
            $out[] = '## Categories';
            foreach ($categories as $cat) {
                $out[] = '- ['.$cat->name.']('.route('products.category', $cat).') — '.$cat->product_type->label();
            }
            $out[] = '';
        }

        if ($featured->isNotEmpty()) {
            $out[] = '## Sample Active Inventory';
            foreach ($featured as $prod) {
                $stock = $prod->isInStock() ? $prod->stock_quantity.' in stock' : 'available on enquiry';
                $out[] = '- ['.$prod->name.']('.route('products.show', $prod).') | Brand: '.($prod->brand?->name ?? 'N/A').' | INR '.number_format((float) $prod->price, 2, '.', '').' | HSN '.($prod->hsn_code ?: '8517').' | '.$stock;
            }
            $out[] = '';
        }

        return response(implode("\n", $out), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
