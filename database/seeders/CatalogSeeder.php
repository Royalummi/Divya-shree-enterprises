<?php

namespace Database\Seeders;

use App\Enums\ComponentQualityGrade;
use App\Enums\ComponentType;
use App\Enums\ConditionGrade;
use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CatalogSeeder extends Seeder
{
    /**
     * Seed realistic initial catalog items across Used Phones, Repaired Phones, and Mobile Components.
     */
    public function run(): void
    {
        $brands = collect([
            ['name' => 'Apple', 'slug' => 'apple'],
            ['name' => 'Samsung', 'slug' => 'samsung'],
            ['name' => 'OnePlus', 'slug' => 'oneplus'],
            ['name' => 'Xiaomi', 'slug' => 'xiaomi'],
            ['name' => 'Vivo', 'slug' => 'vivo'],
            ['name' => 'Realme', 'slug' => 'realme'],
        ])->mapWithKeys(fn (array $item) => [
            $item['slug'] => Brand::updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'is_active' => true]
            ),
        ]);

        $categories = collect([
            [
                'name' => 'Used Flagship Phones',
                'slug' => 'used-flagship-phones',
                'product_type' => ProductType::UsedPhone,
                'description' => 'Quality-tested pre-owned flagship smartphones.',
            ],
            [
                'name' => 'Budget & 5G Midrange Phones',
                'slug' => 'used-budget-midrange-phones',
                'product_type' => ProductType::UsedPhone,
                'description' => 'Value pre-owned 5G & 4G smartphones verified by our technicians.',
            ],
            [
                'name' => 'Certified Repaired Phones',
                'slug' => 'certified-repaired-phones',
                'product_type' => ProductType::RepairedPhone,
                'description' => 'Professionally repaired smartphones with transparent service history.',
            ],
            [
                'name' => 'OLED & LCD Displays',
                'slug' => 'displays-touch-screens',
                'product_type' => ProductType::Component,
                'description' => 'True Tone OLED and AMOLED display assemblies for major brands.',
            ],
            [
                'name' => 'Batteries & Charging Parts',
                'slug' => 'batteries-charging-parts',
                'product_type' => ProductType::Component,
                'description' => 'Tested zero-cycle batteries, Type-C sub-boards, and power packs.',
            ],
            [
                'name' => 'Charging Flex & Connectors',
                'slug' => 'charging-cables-flex',
                'product_type' => ProductType::Component,
                'description' => 'OEM dock flex boards, SIM trays, and internal ribbon connectors.',
            ],
            [
                'name' => 'Cameras & Back Glass',
                'slug' => 'cameras-housing-parts',
                'product_type' => ProductType::Component,
                'description' => 'OIS camera modules, back glass panels, and mid-frame housings.',
            ],
            [
                'name' => 'Motherboard ICs & Audio',
                'slug' => 'motherboard-ics-audio',
                'product_type' => ProductType::Component,
                'description' => 'Power management ICs, charging chips, and earpiece sensor flexes.',
            ],
        ])->mapWithKeys(fn (array $item) => [
            $item['slug'] => Category::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'product_type' => $item['product_type'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            ),
        ]);

        $phones = [
            [
                'sku' => 'DSE-UP-IP13-128',
                'name' => 'Apple iPhone 13 128GB (Mint)',
                'slug' => 'apple-iphone-13-128gb-mint',
                'product_type' => ProductType::UsedPhone,
                'brand' => 'apple',
                'category' => 'used-flagship-phones',
                'price' => 36500.00,
                'compare_at_price' => 42000.00,
                'stock_quantity' => 3,
                'warranty_days' => 30,
                'short_description' => 'Clean condition iPhone 13 with 89% battery health and original display.',
                'description' => '32-point hardware tested pre-owned iPhone 13. Face ID, True Tone, and 5G verified.',
                'is_featured' => true,
                'spec' => [
                    'model_name' => 'iPhone 13',
                    'storage_gb' => 128,
                    'ram_gb' => 4,
                    'color' => 'Midnight',
                    'battery_health_percent' => 89,
                    'condition_grade' => ConditionGrade::Mint,
                    'network_type' => '5G',
                    'imei_last_4' => '4821',
                    'repair_summary' => null,
                    'included_accessories' => 'Original Box & USB-C to Lightning Cable',
                ],
            ],
            [
                'sku' => 'DSE-UP-S23-256',
                'name' => 'Samsung Galaxy S23 5G 256GB (Good)',
                'slug' => 'samsung-galaxy-s23-5g-256gb-good',
                'product_type' => ProductType::UsedPhone,
                'brand' => 'samsung',
                'category' => 'used-flagship-phones',
                'price' => 38900.00,
                'compare_at_price' => 45000.00,
                'stock_quantity' => 2,
                'warranty_days' => 30,
                'short_description' => 'Snapdragon 8 Gen 2 flagship in Good condition with crisp AMOLED display.',
                'description' => 'Light frame wear, spotless screen, all cameras and ultrasonic fingerprint verified.',
                'is_featured' => true,
                'spec' => [
                    'model_name' => 'Galaxy S23 5G',
                    'storage_gb' => 256,
                    'ram_gb' => 8,
                    'color' => 'Phantom Black',
                    'battery_health_percent' => 91,
                    'condition_grade' => ConditionGrade::Good,
                    'network_type' => '5G',
                    'imei_last_4' => '7319',
                    'repair_summary' => null,
                    'included_accessories' => '25W Type-C Adapter & Cable',
                ],
            ],
            [
                'sku' => 'DSE-UP-RN12P-128',
                'name' => 'Xiaomi Redmi Note 12 Pro 5G 128GB (Good)',
                'slug' => 'xiaomi-redmi-note-12-pro-5g-128gb-good',
                'product_type' => ProductType::UsedPhone,
                'brand' => 'xiaomi',
                'category' => 'used-budget-midrange-phones',
                'price' => 14500.00,
                'compare_at_price' => 17999.00,
                'stock_quantity' => 4,
                'warranty_days' => 15,
                'short_description' => '120Hz AMOLED 5G midrange device tested for everyday reliability.',
                'description' => 'No screen burn-in, solid battery backup, and clean back glass.',
                'is_featured' => false,
                'spec' => [
                    'model_name' => 'Redmi Note 12 Pro 5G',
                    'storage_gb' => 128,
                    'ram_gb' => 6,
                    'color' => 'Stardust Purple',
                    'battery_health_percent' => 90,
                    'condition_grade' => ConditionGrade::Good,
                    'network_type' => '5G',
                    'imei_last_4' => '1904',
                    'repair_summary' => null,
                    'included_accessories' => 'SIM Ejector & Silicone Case',
                ],
            ],
            [
                'sku' => 'DSE-RP-OP11R-256',
                'name' => 'OnePlus 11R 5G 256GB (Repaired)',
                'slug' => 'oneplus-11r-5g-256gb-repaired',
                'product_type' => ProductType::RepairedPhone,
                'brand' => 'oneplus',
                'category' => 'certified-repaired-phones',
                'price' => 23500.00,
                'compare_at_price' => 29000.00,
                'stock_quantity' => 2,
                'warranty_days' => 90,
                'short_description' => 'Service-center quality OLED replacement and fresh OEM battery installed.',
                'description' => 'Professionally repaired by Divya Shree Enterprises technicians with 90-day shop warranty.',
                'is_featured' => true,
                'spec' => [
                    'model_name' => 'OnePlus 11R 5G',
                    'storage_gb' => 256,
                    'ram_gb' => 16,
                    'color' => 'Galactic Silver',
                    'battery_health_percent' => 100,
                    'condition_grade' => ConditionGrade::Refurbished,
                    'network_type' => '5G',
                    'imei_last_4' => '6650',
                    'repair_summary' => 'Replaced AMOLED display assembly with OEM-grade unit and installed new 5000mAh battery.',
                    'included_accessories' => 'Type-C Cable & Warranty Card',
                ],
            ],
            [
                'sku' => 'DSE-RP-IP12-64',
                'name' => 'Apple iPhone 12 64GB (Repaired)',
                'slug' => 'apple-iphone-12-64gb-repaired',
                'product_type' => ProductType::RepairedPhone,
                'brand' => 'apple',
                'category' => 'certified-repaired-phones',
                'price' => 24900.00,
                'compare_at_price' => 30500.00,
                'stock_quantity' => 2,
                'warranty_days' => 60,
                'short_description' => 'New battery + charging flex serviced, Face ID and cameras 100% functional.',
                'description' => 'Tested for 48 hours post-repair for thermal, cellular, and charging stability.',
                'is_featured' => false,
                'spec' => [
                    'model_name' => 'iPhone 12',
                    'storage_gb' => 64,
                    'ram_gb' => 4,
                    'color' => 'Blue',
                    'battery_health_percent' => 100,
                    'condition_grade' => ConditionGrade::Refurbished,
                    'network_type' => '5G',
                    'imei_last_4' => '8102',
                    'repair_summary' => 'New zero-cycle battery installed; Lightning charging port flex replaced.',
                    'included_accessories' => 'USB-C to Lightning Cable',
                ],
            ],
            [
                'sku' => 'DSE-UP-IP14P-128',
                'name' => 'Apple iPhone 14 Pro 128GB (Mint)',
                'slug' => 'apple-iphone-14-pro-128gb-mint',
                'product_type' => ProductType::UsedPhone,
                'brand' => 'apple',
                'category' => 'used-flagship-phones',
                'price' => 61900.00,
                'compare_at_price' => 72000.00,
                'stock_quantity' => 2,
                'warranty_days' => 30,
                'short_description' => '120Hz ProMotion OLED iPhone 14 Pro in Mint cosmetic condition with 90% battery.',
                'description' => 'Zero screen scratches, original Dynamic Island OLED panel, Face ID & LiDAR scanner bench-verified.',
                'is_featured' => true,
                'spec' => [
                    'model_name' => 'iPhone 14 Pro',
                    'storage_gb' => 128,
                    'ram_gb' => 6,
                    'color' => 'Space Black',
                    'battery_health_percent' => 90,
                    'condition_grade' => ConditionGrade::Mint,
                    'network_type' => '5G',
                    'imei_last_4' => '9120',
                    'repair_summary' => null,
                    'included_accessories' => 'USB-C to Lightning Cable & SIM Pin',
                ],
            ],
            [
                'sku' => 'DSE-UP-RMZ60-128',
                'name' => 'Realme Narzo 60 5G 128GB (Mint)',
                'slug' => 'realme-narzo-60-5g-128gb-mint',
                'product_type' => ProductType::UsedPhone,
                'brand' => 'realme',
                'category' => 'used-budget-midrange-phones',
                'price' => 11900.00,
                'compare_at_price' => 15999.00,
                'stock_quantity' => 5,
                'warranty_days' => 15,
                'short_description' => 'Curved AMOLED 5G daily driver with clean vegan leather back and 93% battery health.',
                'description' => '32-point hardware QC completed; fast 33W SuperVOOC charging and dual 5G SIM tested.',
                'is_featured' => false,
                'spec' => [
                    'model_name' => 'Narzo 60 5G',
                    'storage_gb' => 128,
                    'ram_gb' => 8,
                    'color' => 'Mars Orange',
                    'battery_health_percent' => 93,
                    'condition_grade' => ConditionGrade::Mint,
                    'network_type' => '5G',
                    'imei_last_4' => '3478',
                    'repair_summary' => null,
                    'included_accessories' => 'Type-C Cable & Clear Case',
                ],
            ],
            [
                'sku' => 'DSE-RP-S21FE-128',
                'name' => 'Samsung Galaxy S21 FE 5G 128GB (Repaired)',
                'slug' => 'samsung-galaxy-s21-fe-5g-128gb-repaired',
                'product_type' => ProductType::RepairedPhone,
                'brand' => 'samsung',
                'category' => 'certified-repaired-phones',
                'price' => 18900.00,
                'compare_at_price' => 24999.00,
                'stock_quantity' => 3,
                'warranty_days' => 90,
                'short_description' => 'Fresh OEM AMOLED display & charging sub-board installed with 90-day warranty.',
                'description' => 'Repaired in our workshop using Samsung OEM-grade display module; 48-hour burn-in verified.',
                'is_featured' => false,
                'spec' => [
                    'model_name' => 'Galaxy S21 FE 5G',
                    'storage_gb' => 128,
                    'ram_gb' => 8,
                    'color' => 'Olive',
                    'battery_health_percent' => 96,
                    'condition_grade' => ConditionGrade::Refurbished,
                    'network_type' => '5G',
                    'imei_last_4' => '5524',
                    'repair_summary' => 'Installed fresh Dynamic AMOLED 2X panel and Type-C charging daughterboard.',
                    'included_accessories' => 'Type-C Data Cable & Warranty Slip',
                ],
            ],
        ];

        foreach ($phones as $item) {
            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'product_type' => $item['product_type'],
                    'brand_id' => $brands[$item['brand']]->id,
                    'category_id' => $categories[$item['category']]->id,
                    'price' => $item['price'],
                    'compare_at_price' => $item['compare_at_price'],
                    'stock_quantity' => $item['stock_quantity'],
                    'warranty_days' => $item['warranty_days'],
                    'short_description' => $item['short_description'],
                    'description' => $item['description'],
                    'is_featured' => $item['is_featured'],
                    'is_active' => true,
                ]
            );

            $product->phoneSpec()->updateOrCreate(
                ['product_id' => $product->id],
                $item['spec']
            );
        }

        $components = [
            [
                'sku' => 'DSE-CMP-IP13-OLED',
                'name' => 'iPhone 13 Soft OLED Display Assembly',
                'slug' => 'iphone-13-soft-oled-display-assembly',
                'brand' => 'apple',
                'category' => 'displays-touch-screens',
                'price' => 6800.00,
                'compare_at_price' => 7900.00,
                'stock_quantity' => 12,
                'warranty_days' => 30,
                'short_description' => 'True Tone programmable Soft OLED panel with oleophobic coating.',
                'description' => 'Pre-tested display digitizer assembly suitable for clean, color-accurate repairs.',
                'is_featured' => true,
                'spec' => [
                    'component_type' => ComponentType::Display,
                    'compatible_models' => 'Apple iPhone 13 (A2633, A2482, A2631)',
                    'quality_grade' => ComponentQualityGrade::Oem,
                    'part_number' => 'DSE-OLED-IP13-01',
                ],
            ],
            [
                'sku' => 'DSE-CMP-SAM-A52-BAT',
                'name' => 'Samsung Galaxy A52 / A52s Original Pull Battery (4500mAh)',
                'slug' => 'samsung-galaxy-a52-a52s-battery-4500mah',
                'brand' => 'samsung',
                'category' => 'batteries-charging-parts',
                'price' => 1350.00,
                'compare_at_price' => 1650.00,
                'stock_quantity' => 20,
                'warranty_days' => 30,
                'short_description' => 'Tested capacity lithium-ion battery with adhesive strip.',
                'description' => 'Checked for internal resistance and swelling prior to dispatch.',
                'is_featured' => true,
                'spec' => [
                    'component_type' => ComponentType::Battery,
                    'compatible_models' => 'Samsung Galaxy A52 4G, Galaxy A52 5G, Galaxy A52s 5G (EB-BG781ABY)',
                    'quality_grade' => ComponentQualityGrade::OriginalPull,
                    'part_number' => 'EB-BG781ABY',
                ],
            ],
            [
                'sku' => 'DSE-CMP-RN11-CHG',
                'name' => 'Xiaomi Redmi Note 11 Type-C Charging Sub-Board',
                'slug' => 'xiaomi-redmi-note-11-type-c-charging-sub-board',
                'brand' => 'xiaomi',
                'category' => 'batteries-charging-parts',
                'price' => 450.00,
                'compare_at_price' => null,
                'stock_quantity' => 35,
                'warranty_days' => 7,
                'short_description' => 'Fast-charge compatible Type-C port & primary mic sub-board.',
                'description' => 'Supports 33W Mi Turbo Charge with full IC protection.',
                'is_featured' => false,
                'spec' => [
                    'component_type' => ComponentType::ChargingPort,
                    'compatible_models' => 'Redmi Note 11, Redmi Note 11S',
                    'quality_grade' => ComponentQualityGrade::AftermarketA,
                    'part_number' => 'DSE-CHG-RN11',
                ],
            ],
            [
                'sku' => 'DSE-CMP-VIVO-V25-CAM',
                'name' => 'Vivo V25 5G 64MP OIS Rear Camera Module',
                'slug' => 'vivo-v25-5g-64mp-ois-rear-camera-module',
                'brand' => 'vivo',
                'category' => 'cameras-housing-parts',
                'price' => 2200.00,
                'compare_at_price' => null,
                'stock_quantity' => 6,
                'warranty_days' => 15,
                'short_description' => 'Original pulled main OIS rear camera module, focus tested.',
                'description' => 'Pulled from donor board, verified for sharp autofocus and optical stabilization.',
                'is_featured' => false,
                'spec' => [
                    'component_type' => ComponentType::Camera,
                    'compatible_models' => 'Vivo V25 5G (V2202)',
                    'quality_grade' => ComponentQualityGrade::OriginalPull,
                    'part_number' => 'V2202-CAM-MAIN',
                ],
            ],
            [
                'sku' => 'DSE-CMP-S22-AMOLED',
                'name' => 'Samsung Galaxy S22 5G Service Pack AMOLED Frame',
                'slug' => 'samsung-galaxy-s22-5g-service-pack-amoled-frame',
                'brand' => 'samsung',
                'category' => 'displays-touch-screens',
                'price' => 11400.00,
                'compare_at_price' => 13500.00,
                'stock_quantity' => 7,
                'warranty_days' => 30,
                'short_description' => '120Hz Dynamic AMOLED 2X display pre-mounted with original mid-frame.',
                'description' => 'Factory service pack OLED screen tested for fingerprint calibration and 120Hz touch response.',
                'is_featured' => false,
                'spec' => [
                    'component_type' => ComponentType::Display,
                    'compatible_models' => 'Samsung Galaxy S22 5G (SM-S901B, SM-S901E)',
                    'quality_grade' => ComponentQualityGrade::Oem,
                    'part_number' => 'GH82-27988A',
                ],
            ],
            [
                'sku' => 'DSE-CMP-OPNCE3-FLX',
                'name' => 'OnePlus Nord CE 3 Type-C Charging Dock Flex Board',
                'slug' => 'oneplus-nord-ce-3-type-c-charging-dock-flex-board',
                'brand' => 'oneplus',
                'category' => 'charging-cables-flex',
                'price' => 620.00,
                'compare_at_price' => 799.00,
                'stock_quantity' => 24,
                'warranty_days' => 15,
                'short_description' => 'Original-spec 80W SuperVOOC compatible USB-C dock and mic board.',
                'description' => 'Tested for fast charge data handshake, primary microphone clarity, and SIM detection.',
                'is_featured' => false,
                'spec' => [
                    'component_type' => ComponentType::ChargingPort,
                    'compatible_models' => 'OnePlus Nord CE 3 5G (CPH2569)',
                    'quality_grade' => ComponentQualityGrade::Oem,
                    'part_number' => 'DSE-FLX-OPNCE3',
                ],
            ],
            [
                'sku' => 'DSE-CMP-IP12-FLX',
                'name' => 'Apple iPhone 12 Original Pull Lightning Port Flex',
                'slug' => 'apple-iphone-12-original-pull-lightning-port-flex',
                'brand' => 'apple',
                'category' => 'charging-cables-flex',
                'price' => 1150.00,
                'compare_at_price' => 1450.00,
                'stock_quantity' => 16,
                'warranty_days' => 30,
                'short_description' => 'Genuine pulled charging dock flex with intact barometer and mics.',
                'description' => 'Prevents 3-minute panic restarts caused by aftermarket charging flexes.',
                'is_featured' => false,
                'spec' => [
                    'component_type' => ComponentType::ChargingPort,
                    'compatible_models' => 'Apple iPhone 12, iPhone 12 Pro (A2403, A2407)',
                    'quality_grade' => ComponentQualityGrade::OriginalPull,
                    'part_number' => '821-02777-A',
                ],
            ],
            [
                'sku' => 'DSE-CMP-IP13-BGLS',
                'name' => 'Apple iPhone 13 Midnight Back Glass & Camera Ring',
                'slug' => 'apple-iphone-13-midnight-back-glass-camera-ring',
                'brand' => 'apple',
                'category' => 'cameras-housing-parts',
                'price' => 980.00,
                'compare_at_price' => 1299.00,
                'stock_quantity' => 18,
                'warranty_days' => 15,
                'short_description' => 'Big-hole laser-cut OEM back glass with MagSafe magnet alignment.',
                'description' => 'Oleophobic tempered back cover pre-fitted with sapphire-coated rear camera lens rings.',
                'is_featured' => false,
                'spec' => [
                    'component_type' => ComponentType::Housing,
                    'compatible_models' => 'Apple iPhone 13 (A2633, A2482)',
                    'quality_grade' => ComponentQualityGrade::AftermarketA,
                    'part_number' => 'DSE-HSG-IP13-MN',
                ],
            ],
            [
                'sku' => 'DSE-CMP-PM8350-IC',
                'name' => 'Qualcomm PM8350 / PM8350B Power Management IC Set',
                'slug' => 'qualcomm-pm8350-pm8350b-power-management-ic-set',
                'brand' => 'xiaomi',
                'category' => 'motherboard-ics-audio',
                'price' => 780.00,
                'compare_at_price' => null,
                'stock_quantity' => 40,
                'warranty_days' => 7,
                'short_description' => 'Factory sealed SMD PMIC chip pair for Snapdragon 888 / 8 Gen series boards.',
                'description' => 'Vacuum-packed new BGA chips inspected under stereo microscope before dispatch.',
                'is_featured' => false,
                'spec' => [
                    'component_type' => ComponentType::IcChip,
                    'compatible_models' => 'Xiaomi Mi 11, OnePlus 9 Pro, Samsung S21 SD',
                    'quality_grade' => ComponentQualityGrade::Oem,
                    'part_number' => 'PM8350-002',
                ],
            ],
            [
                'sku' => 'DSE-CMP-IP13P-EAR',
                'name' => 'Apple iPhone 13 Pro Top Earpiece Speaker Assembly',
                'slug' => 'apple-iphone-13-pro-top-earpiece-speaker-assembly',
                'brand' => 'apple',
                'category' => 'motherboard-ics-audio',
                'price' => 890.00,
                'compare_at_price' => 1150.00,
                'stock_quantity' => 15,
                'warranty_days' => 30,
                'short_description' => 'Original pull top earpiece speaker module (does not pair Face ID flood).',
                'description' => 'Clean acoustic mesh, crisp call clarity, micro-solder verified.',
                'is_featured' => false,
                'spec' => [
                    'component_type' => ComponentType::Other,
                    'compatible_models' => 'Apple iPhone 13 Pro, iPhone 13 Pro Max',
                    'quality_grade' => ComponentQualityGrade::OriginalPull,
                    'part_number' => 'DSE-AUD-IP13P',
                ],
            ],
        ];

        foreach ($components as $item) {
            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'product_type' => ProductType::Component,
                    'brand_id' => $brands[$item['brand']]->id,
                    'category_id' => $categories[$item['category']]->id,
                    'price' => $item['price'],
                    'compare_at_price' => $item['compare_at_price'],
                    'stock_quantity' => $item['stock_quantity'],
                    'warranty_days' => $item['warranty_days'],
                    'short_description' => $item['short_description'],
                    'description' => $item['description'],
                    'is_featured' => $item['is_featured'],
                    'is_active' => true,
                ]
            );

            $product->componentSpec()->updateOrCreate(
                ['product_id' => $product->id],
                $item['spec']
            );
        }

        $imageMap = [
            'DSE-UP-IP13-128' => ['iphone-13.jpg', 'iphone-13-back.jpg'],
            'DSE-UP-IP14P-128' => ['iphone-13-back.jpg', 'iphone-13.jpg'],
            'DSE-UP-S23-256' => ['galaxy-s23.jpg'],
            'DSE-UP-RN12P-128' => ['redmi-note-12.jpg'],
            'DSE-UP-RMZ60-128' => ['redmi-note-12.jpg'],
            'DSE-RP-OP11R-256' => ['oneplus-repaired.jpg', 'phone-repair.jpg'],
            'DSE-RP-IP12-64' => ['iphone-12.jpg', 'phone-repair.jpg'],
            'DSE-RP-S21FE-128' => ['galaxy-s23.jpg', 'phone-repair.jpg'],
            'DSE-CMP-IP13-OLED' => ['oled-display.jpg'],
            'DSE-CMP-S22-AMOLED' => ['oled-display.jpg'],
            'DSE-CMP-SAM-A52-BAT' => ['phone-battery.jpg'],
            'DSE-CMP-RN11-CHG' => ['charging-port.jpg'],
            'DSE-CMP-OPNCE3-FLX' => ['charging-port.jpg'],
            'DSE-CMP-IP12-FLX' => ['charging-port.jpg'],
            'DSE-CMP-VIVO-V25-CAM' => ['camera-module.jpg'],
            'DSE-CMP-IP13-BGLS' => ['iphone-13-back.jpg'],
            'DSE-CMP-PM8350-IC' => ['phone-repair.jpg'],
            'DSE-CMP-IP13P-EAR' => ['phone-repair.jpg'],
        ];

        foreach ($imageMap as $sku => $filenames) {
            $product = Product::where('sku', $sku)->first();
            if ($product) {
                $this->attachSeedImages($product, $filenames);
            }
        }
    }

    /**
     * Copy bundled real product photos into public storage and attach idempotently.
     *
     * @param  array<int, string>  $filenames
     */
    private function attachSeedImages(Product $product, array $filenames): void
    {
        $assetsDir = database_path('seeders/assets/products');

        foreach (array_values($filenames) as $index => $filename) {
            $source = $assetsDir.DIRECTORY_SEPARATOR.$filename;
            if (! is_file($source)) {
                continue;
            }

            $storagePath = "products/seed/{$filename}";
            if (! Storage::disk('public')->exists($storagePath)) {
                Storage::disk('public')->put($storagePath, (string) file_get_contents($source));
            }

            $product->images()->updateOrCreate(
                ['image_path' => $storagePath],
                [
                    'alt_text' => $product->name,
                    'is_primary' => $index === 0,
                    'sort_order' => $index,
                ]
            );
        }
    }
}
