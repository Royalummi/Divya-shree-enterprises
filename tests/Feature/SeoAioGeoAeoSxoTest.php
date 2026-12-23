<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAioGeoAeoSxoTest extends TestCase
{
    use RefreshDatabase;

    public function test_seo_meta_canonical_og_robots_and_filtered_noindex_work_correctly(): void
    {
        $category = Category::factory()->create(['is_active' => true, 'product_type' => ProductType::UsedPhone->value]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'is_active' => true,
            'stock_quantity' => 3,
            'allow_direct_checkout' => true,
        ]);

        // Home: index, follow + canonical + OG + Twitter
        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSee('<link rel="canonical" href="'.route('home').'">', false);
        $home->assertSee('<meta name="robots" content="index, follow">', false);
        $home->assertSee('<meta property="og:site_name" content="Divya Shree Enterprises">', false);
        $home->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

        // Filtered search page: canonical to clean /products + noindex, follow
        $filtered = $this->get(route('products.index', ['search' => 'iPhone']));
        $filtered->assertOk();
        $filtered->assertSee('<link rel="canonical" href="'.route('products.index').'">', false);
        $filtered->assertSee('<meta name="robots" content="noindex, follow">', false);

        // Transactional pages: strict noindex, nofollow
        $this->get(route('track-order.create'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        // Product page: og:type product + canonical
        $pdp = $this->get(route('products.show', $product));
        $pdp->assertOk();
        $pdp->assertSee('<meta property="og:type" content="product">', false);
        $pdp->assertSee('<link rel="canonical" href="'.route('products.show', $product).'">', false);
    }

    public function test_aio_geo_llms_txt_sitemap_and_structured_json_ld_schemas(): void
    {
        $category = Category::factory()->create(['name' => 'Used Smartphones', 'is_active' => true]);
        $activeProduct = Product::factory()->create([
            'name' => 'iPhone 14 128GB Blue',
            'category_id' => $category->id,
            'price' => 42000.00,
            'hsn_code' => '85171300',
            'is_active' => true,
            'stock_quantity' => 2,
            'allow_direct_checkout' => true,
        ]);
        $inactiveProduct = Product::factory()->create([
            'name' => 'Secret Draft Device',
            'category_id' => $category->id,
            'is_active' => false,
        ]);

        // Sitemap includes active product/category and excludes inactive product
        $sitemap = $this->get(route('seo.sitemap'));
        $sitemap->assertOk();
        $this->assertStringContainsString('application/xml', (string) $sitemap->headers->get('Content-Type'));
        $sitemap->assertSee(route('products.show', $activeProduct));
        $sitemap->assertSee(route('products.category', $category));
        $sitemap->assertDontSee(route('products.show', $inactiveProduct));

        // Red Team XML well-formedness check
        $xml = simplexml_load_string((string) $sitemap->getContent());
        $this->assertNotFalse($xml);

        // llms.txt exposes AIO/GEO store facts & active items only
        $llms = $this->get(route('seo.llms'));
        $llms->assertOk();
        $this->assertStringContainsString('text/plain', (string) $llms->headers->get('Content-Type'));
        $llms->assertSee('Divya Shree Enterprises');
        $llms->assertSee('Razorpay');
        $llms->assertSee('CGST+SGST');
        $llms->assertSee($activeProduct->name);
        $llms->assertDontSee($inactiveProduct->name);

        // Home contains ElectronicsStore, WebSite SearchAction, and FAQPage JSON-LD
        $homeHtml = (string) $this->get(route('home'))->getContent();
        $this->assertStringContainsString('"@type":"ElectronicsStore"', $homeHtml);
        $this->assertStringContainsString('"@type":"SearchAction"', $homeHtml);
        $this->assertStringContainsString('"@type":"FAQPage"', $homeHtml);

        // Product page contains Product + Offer INR + BreadcrumbList JSON-LD
        $pdpHtml = (string) $this->get(route('products.show', $activeProduct))->getContent();
        $this->assertStringContainsString('"@type":"Product"', $pdpHtml);
        $this->assertStringContainsString('"priceCurrency":"INR"', $pdpHtml);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $pdpHtml);
    }

    public function test_aeo_faqs_and_sxo_buy_now_checkout_flow_work_cleanly(): void
    {
        $product = Product::factory()->create([
            'price' => 14500.00,
            'hsn_code' => '85171300',
            'gst_rate' => 18.00,
            'stock_quantity' => 3,
            'is_active' => true,
            'allow_direct_checkout' => true,
        ]);

        // AEO visible FAQ + PDP quick facts
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Frequently Asked Questions')
            ->assertSee('Does Divya Shree Enterprises issue GST tax invoices');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Buy Now (Razorpay)')
            ->assertSee('85171300 (18%)');

        // SXO: Buy Now adds item and routes directly to /checkout
        $this->post(route('enquiry-cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'redirect_to' => 'checkout',
        ])->assertRedirect(route('checkout.index'));

        $this->assertDatabaseHas('enquiry_cart_items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        // SXO: Catalog search chips & result count
        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Popular searches:')
            ->assertSee('matching items');
    }

    public function test_red_team_json_ld_script_breakout_is_blocked_and_robots_protects_private_routes(): void
    {
        // Red Team: product name attempts </script><script>alert(1)</script> injection inside JSON-LD
        $evilTitle = 'Phone </script><script>alert(1)</script>';
        $product = Product::factory()->create([
            'name' => $evilTitle,
            'is_active' => true,
            'stock_quantity' => 1,
        ]);

        $pdp = $this->get(route('products.show', $product));
        $pdp->assertOk();
        $pdp->assertDontSee('</script><script>alert(1)</script>', false);
        $pdp->assertSee('\u003C/script\u003E\u003Cscript\u003Ealert(1)\u003C/script\u003E', false);

        // Blue Team: robots.txt protects transactional & admin paths while opening sitemap & llms.txt
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertIsString($robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /checkout', $robots);
        $this->assertStringContainsString('Disallow: /account', $robots);
        $this->assertStringContainsString('Disallow: /orders/', $robots);
        $this->assertStringContainsString('Disallow: /webhooks/', $robots);
        $this->assertStringContainsString('Sitemap: /sitemap.xml', $robots);
        $this->assertStringContainsString('Allow: /llms.txt', $robots);
    }
}
