<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            /*
            |--------------------------------------------------------------------------
            | ADMIN USER
            |--------------------------------------------------------------------------
            */

            $adminEmail = env('ADMIN_EMAIL', 'admin@example.com');
            $adminPassword = env('ADMIN_PASSWORD', 'ChangeMe123!');

            User::firstOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => 'Store Administrator',
                    'password' => Hash::make($adminPassword),
                    'is_admin' => true,
                ]
            );

            User::where('email', $adminEmail)
                ->update(['is_admin' => true]);

            /*
            |--------------------------------------------------------------------------
            | STORE SETTINGS
            |--------------------------------------------------------------------------
            */

            if (!Setting::first()) {
                Setting::create([
                    'site_name' => 'JSS Electronics',
                    'tagline' => 'Everyday essentials, thoughtfully selected.',
                    'marquee_text' => "FREE SHIPPING ON ALL ORDERS 🚚\n"
                        . "EXTRA 5% OFF ON ONLINE PAYMENT 💳\n"
                        . "CASH ON DELIVERY 💵\n"
                        . "DISPATCH WITHIN 48 HOURS 💗\n"
                        . "EASY 7-DAY RETURNS 🔁\n"
                        . "NEW DROPS EVERY WEEK ✨",
                    'footer_about' => 'Discover carefully selected electronics, accessories and everyday essentials.',
                    'footer_copyright' => '© ' . date('Y') . ' JSS Electronics. All Rights Reserved.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | CATEGORIES
            |--------------------------------------------------------------------------
            */

            $categoryNames = [
                'Accessories',
                'Audio',
                'Mobile Phones',
                'Unisex glasses',
                'Wearables',
            ];

            $categories = [];

            foreach ($categoryNames as $name) {
                $categories[$name] = Category::updateOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'name' => $name,
                        'is_active' => true,
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | SUBCATEGORIES
            |--------------------------------------------------------------------------
            */

            $subCategoryData = [
                ['Accessories', 'Chargers'],
                ['Accessories', 'Cables'],
                ['Accessories', 'Phone Stands'],
                ['Audio', 'Earbuds'],
                ['Audio', 'Speakers'],
                ['Audio', 'Neckbands'],
                ['Mobile Phones', 'Smartphones'],
                ['Unisex glasses', 'Sunglasses'],
                ['Wearables', 'Smart Watches'],
                ['Wearables', 'Analog Watches'],
            ];

            $subCategories = [];

            foreach ($subCategoryData as [$categoryName, $subName]) {
                $slug = Str::slug($categoryName . '-' . $subName);

                $subCategories[$subName] = SubCategory::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'category_id' => $categories[$categoryName]->id,
                        'name' => $subName,
                        'is_active' => true,
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | BRANDS
            |--------------------------------------------------------------------------
            */

            $brandNames = [
                'boAt',
                'Noise',
                'Samsung',
                'Fastrack',
                'JBL',
            ];

            $brands = [];

            foreach ($brandNames as $name) {
                $brands[$name] = Brand::updateOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'name' => $name,
                        'is_active' => true,
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | PRODUCTS
            |--------------------------------------------------------------------------
            |
            | Product fields:
            | category, subcategory, brand, name, slug, SKU, description,
            | price, sale price, stock, unit, warranty, badge, colours,
            | specifications, gallery, image and active status.
            |
            */

            $products = [

                [
                    'name' => 'Wireless Bluetooth Earbuds',
                    'sku' => 'AUD-BOAT-001',
                    'category' => 'Audio',
                    'subcategory' => 'Earbuds',
                    'brand' => 'boAt',
                    'description' => 'Wireless Bluetooth earbuds with a compact charging case, clear sound, comfortable fit and reliable everyday connectivity.',
                    'price' => 2499,
                    'sale_price' => 1799,
                    'stock' => 35,
                    'unit' => 'pcs',
                    'warranty' => '1 year',
                    'badge' => 'Bestseller',
                    'colors' => ['Black', 'White', 'Blue'],
                    'specifications' => [
                        ['label' => 'Connectivity', 'value' => 'Bluetooth'],
                        ['label' => 'Type', 'value' => 'Wireless In-Ear'],
                        ['label' => 'Charging', 'value' => 'USB-C'],
                        ['label' => 'Microphone', 'value' => 'Built-in'],
                    ],
                    'variants' => [
                        [
                            'name' => 'Black',
                            'sku' => 'AUD-BOAT-001-BLK',
                            'price' => 2499,
                            'sale_price' => 1799,
                            'stock' => 15,
                            'attributes' => ['Colour' => 'Black'],
                            'description' => 'Black wireless earbuds.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Black'],
                            ],
                        ],
                        [
                            'name' => 'White',
                            'sku' => 'AUD-BOAT-001-WHT',
                            'price' => 2499,
                            'sale_price' => 1799,
                            'stock' => 12,
                            'attributes' => ['Colour' => 'White'],
                            'description' => 'White wireless earbuds.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'White'],
                            ],
                        ],
                        [
                            'name' => 'Blue',
                            'sku' => 'AUD-BOAT-001-BLU',
                            'price' => 2499,
                            'sale_price' => 1799,
                            'stock' => 8,
                            'attributes' => ['Colour' => 'Blue'],
                            'description' => 'Blue wireless earbuds.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Blue'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => 'Portable Bluetooth Speaker',
                    'sku' => 'AUD-JBL-002',
                    'category' => 'Audio',
                    'subcategory' => 'Speakers',
                    'brand' => 'JBL',
                    'description' => 'Portable wireless Bluetooth speaker designed for music at home, outdoors and while travelling.',
                    'price' => 3499,
                    'sale_price' => 2999,
                    'stock' => 20,
                    'unit' => 'pcs',
                    'warranty' => '1 year',
                    'badge' => 'Popular',
                    'colors' => ['Black', 'Red'],
                    'specifications' => [
                        ['label' => 'Connectivity', 'value' => 'Bluetooth'],
                        ['label' => 'Type', 'value' => 'Portable Speaker'],
                        ['label' => 'Usage', 'value' => 'Indoor and Outdoor'],
                        ['label' => 'Charging', 'value' => 'USB'],
                    ],
                    'variants' => [
                        [
                            'name' => 'Black',
                            'sku' => 'AUD-JBL-002-BLK',
                            'price' => 3499,
                            'sale_price' => 2999,
                            'stock' => 12,
                            'attributes' => ['Colour' => 'Black'],
                            'description' => 'Black portable Bluetooth speaker.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Black'],
                            ],
                        ],
                        [
                            'name' => 'Red',
                            'sku' => 'AUD-JBL-002-RED',
                            'price' => 3499,
                            'sale_price' => 2999,
                            'stock' => 8,
                            'attributes' => ['Colour' => 'Red'],
                            'description' => 'Red portable Bluetooth speaker.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Red'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => 'Smart Watch Series Active',
                    'sku' => 'WEA-NOI-003',
                    'category' => 'Wearables',
                    'subcategory' => 'Smart Watches',
                    'brand' => 'Noise',
                    'description' => 'Modern smartwatch with activity tracking, notifications, a bright display and a comfortable everyday strap.',
                    'price' => 4999,
                    'sale_price' => 3299,
                    'stock' => 18,
                    'unit' => 'pcs',
                    'warranty' => '1 year',
                    'badge' => 'New',
                    'colors' => ['Black', 'Silver'],
                    'specifications' => [
                        ['label' => 'Display', 'value' => 'Touch Display'],
                        ['label' => 'Connectivity', 'value' => 'Bluetooth'],
                        ['label' => 'Features', 'value' => 'Activity Tracking'],
                        ['label' => 'Notifications', 'value' => 'Supported'],
                    ],
                    'variants' => [
                        [
                            'name' => 'Black',
                            'sku' => 'WEA-NOI-003-BLK',
                            'price' => 4999,
                            'sale_price' => 3299,
                            'stock' => 10,
                            'attributes' => ['Colour' => 'Black'],
                            'description' => 'Black smartwatch.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Black'],
                            ],
                        ],
                        [
                            'name' => 'Silver',
                            'sku' => 'WEA-NOI-003-SLV',
                            'price' => 4999,
                            'sale_price' => 3299,
                            'stock' => 8,
                            'attributes' => ['Colour' => 'Silver'],
                            'description' => 'Silver smartwatch.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Silver'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => 'Classic Analog Watch',
                    'sku' => 'WEA-FAS-004',
                    'category' => 'Wearables',
                    'subcategory' => 'Analog Watches',
                    'brand' => 'Fastrack',
                    'description' => 'Classic everyday analog watch featuring a clean dial, comfortable strap and timeless styling.',
                    'price' => 2995,
                    'sale_price' => 2399,
                    'stock' => 14,
                    'unit' => 'pcs',
                    'warranty' => '1 year',
                    'badge' => 'Classic',
                    'colors' => ['Black', 'Brown'],
                    'specifications' => [
                        ['label' => 'Display', 'value' => 'Analog'],
                        ['label' => 'Style', 'value' => 'Classic'],
                        ['label' => 'Strap', 'value' => 'Comfort Fit'],
                        ['label' => 'Usage', 'value' => 'Everyday'],
                    ],
                    'variants' => [
                        [
                            'name' => 'Black',
                            'sku' => 'WEA-FAS-004-BLK',
                            'price' => 2995,
                            'sale_price' => 2399,
                            'stock' => 8,
                            'attributes' => ['Colour' => 'Black'],
                            'description' => 'Classic black analog watch.',
                            'specifications' => [
                                ['label' => 'Strap Colour', 'value' => 'Black'],
                            ],
                        ],
                        [
                            'name' => 'Brown',
                            'sku' => 'WEA-FAS-004-BRN',
                            'price' => 2995,
                            'sale_price' => 2399,
                            'stock' => 6,
                            'attributes' => ['Colour' => 'Brown'],
                            'description' => 'Classic brown analog watch.',
                            'specifications' => [
                                ['label' => 'Strap Colour', 'value' => 'Brown'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => 'USB-C Fast Charging Cable',
                    'sku' => 'ACC-SAM-005',
                    'category' => 'Accessories',
                    'subcategory' => 'Cables',
                    'brand' => 'Samsung',
                    'description' => 'Durable USB-C charging and data cable for compatible smartphones, tablets and accessories.',
                    'price' => 799,
                    'sale_price' => 499,
                    'stock' => 60,
                    'unit' => 'pcs',
                    'warranty' => '6 months',
                    'badge' => 'Value',
                    'colors' => ['Black', 'White'],
                    'specifications' => [
                        ['label' => 'Connector', 'value' => 'USB-C'],
                        ['label' => 'Function', 'value' => 'Charging and Data'],
                        ['label' => 'Compatibility', 'value' => 'USB-C Devices'],
                    ],
                    'variants' => [
                        [
                            'name' => '1 Metre',
                            'sku' => 'ACC-SAM-005-1M',
                            'price' => 799,
                            'sale_price' => 499,
                            'stock' => 35,
                            'attributes' => [
                                'Length' => '1 Metre',
                                'Colour' => 'Black',
                            ],
                            'description' => '1 metre USB-C charging cable.',
                            'specifications' => [
                                ['label' => 'Length', 'value' => '1 Metre'],
                            ],
                        ],
                        [
                            'name' => '2 Metre',
                            'sku' => 'ACC-SAM-005-2M',
                            'price' => 999,
                            'sale_price' => 699,
                            'stock' => 25,
                            'attributes' => [
                                'Length' => '2 Metre',
                                'Colour' => 'Black',
                            ],
                            'description' => '2 metre USB-C charging cable.',
                            'specifications' => [
                                ['label' => 'Length', 'value' => '2 Metre'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => '65W Fast Wall Charger',
                    'sku' => 'ACC-BOAT-006',
                    'category' => 'Accessories',
                    'subcategory' => 'Chargers',
                    'brand' => 'boAt',
                    'description' => 'Compact 65W fast wall charger for supported smartphones and electronic accessories.',
                    'price' => 1999,
                    'sale_price' => 1499,
                    'stock' => 25,
                    'unit' => 'pcs',
                    'warranty' => '1 year',
                    'badge' => 'Hot',
                    'colors' => ['White', 'Black'],
                    'specifications' => [
                        ['label' => 'Power', 'value' => '65W'],
                        ['label' => 'Type', 'value' => 'Wall Charger'],
                        ['label' => 'Charging', 'value' => 'Fast Charging'],
                        ['label' => 'Connector', 'value' => 'USB'],
                    ],
                    'variants' => [
                        [
                            'name' => 'White',
                            'sku' => 'ACC-BOAT-006-WHT',
                            'price' => 1999,
                            'sale_price' => 1499,
                            'stock' => 15,
                            'attributes' => ['Colour' => 'White'],
                            'description' => 'White 65W wall charger.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'White'],
                            ],
                        ],
                        [
                            'name' => 'Black',
                            'sku' => 'ACC-BOAT-006-BLK',
                            'price' => 1999,
                            'sale_price' => 1499,
                            'stock' => 10,
                            'attributes' => ['Colour' => 'Black'],
                            'description' => 'Black 65W wall charger.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Black'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => 'Universal Phone Stand',
                    'sku' => 'ACC-NOI-007',
                    'category' => 'Accessories',
                    'subcategory' => 'Phone Stands',
                    'brand' => 'Noise',
                    'description' => 'Adjustable desktop phone stand for hands-free viewing, video calls and everyday desk use.',
                    'price' => 999,
                    'sale_price' => null,
                    'stock' => 40,
                    'unit' => 'pcs',
                    'warranty' => 'No warranty',
                    'badge' => 'Useful',
                    'colors' => ['Black', 'White'],
                    'specifications' => [
                        ['label' => 'Type', 'value' => 'Desktop Stand'],
                        ['label' => 'Design', 'value' => 'Adjustable'],
                        ['label' => 'Compatibility', 'value' => 'Universal'],
                        ['label' => 'Usage', 'value' => 'Phones and Video Calls'],
                    ],
                    'variants' => [
                        [
                            'name' => 'Black',
                            'sku' => 'ACC-NOI-007-BLK',
                            'price' => 999,
                            'sale_price' => null,
                            'stock' => 22,
                            'attributes' => ['Colour' => 'Black'],
                            'description' => 'Black adjustable phone stand.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Black'],
                            ],
                        ],
                        [
                            'name' => 'White',
                            'sku' => 'ACC-NOI-007-WHT',
                            'price' => 999,
                            'sale_price' => null,
                            'stock' => 18,
                            'attributes' => ['Colour' => 'White'],
                            'description' => 'White adjustable phone stand.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'White'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => 'Unisex Classic Sunglasses',
                    'sku' => 'GLA-FAS-008',
                    'category' => 'Unisex glasses',
                    'subcategory' => 'Sunglasses',
                    'brand' => 'Fastrack',
                    'description' => 'Lightweight everyday unisex sunglasses with a timeless frame and comfortable fit.',
                    'price' => 1599,
                    'sale_price' => 1199,
                    'stock' => 22,
                    'unit' => 'pcs',
                    'warranty' => '6 months',
                    'badge' => 'Trending',
                    'colors' => ['Black', 'Brown'],
                    'specifications' => [
                        ['label' => 'Type', 'value' => 'Unisex Sunglasses'],
                        ['label' => 'Frame', 'value' => 'Classic'],
                        ['label' => 'Fit', 'value' => 'Lightweight'],
                        ['label' => 'Style', 'value' => 'Everyday'],
                    ],
                    'variants' => [
                        [
                            'name' => 'Black Frame',
                            'sku' => 'GLA-FAS-008-BLK',
                            'price' => 1599,
                            'sale_price' => 1199,
                            'stock' => 12,
                            'attributes' => ['Frame Colour' => 'Black'],
                            'description' => 'Classic black unisex sunglasses.',
                            'specifications' => [
                                ['label' => 'Frame Colour', 'value' => 'Black'],
                            ],
                        ],
                        [
                            'name' => 'Brown Frame',
                            'sku' => 'GLA-FAS-008-BRN',
                            'price' => 1599,
                            'sale_price' => 1199,
                            'stock' => 10,
                            'attributes' => ['Frame Colour' => 'Brown'],
                            'description' => 'Classic brown unisex sunglasses.',
                            'specifications' => [
                                ['label' => 'Frame Colour', 'value' => 'Brown'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => 'Samsung Galaxy Smartphone',
                    'sku' => 'MOB-SAM-009',
                    'category' => 'Mobile Phones',
                    'subcategory' => 'Smartphones',
                    'brand' => 'Samsung',
                    'description' => 'Samsung smartphone with a vivid display, modern design and dependable everyday performance.',
                    'price' => 18999,
                    'sale_price' => 17499,
                    'stock' => 8,
                    'unit' => 'pcs',
                    'warranty' => '1 year',
                    'badge' => 'Featured',
                    'colors' => ['Black', 'Blue'],
                    'specifications' => [
                        ['label' => 'Brand', 'value' => 'Samsung'],
                        ['label' => 'Product Type', 'value' => 'Smartphone'],
                        ['label' => 'Display', 'value' => 'Touchscreen'],
                        ['label' => 'Connectivity', 'value' => '4G / 5G Compatible'],
                    ],
                    'variants' => [
                        [
                            'name' => '128GB - Black',
                            'sku' => 'MOB-SAM-009-128B',
                            'price' => 18999,
                            'sale_price' => 17499,
                            'stock' => 5,
                            'attributes' => [
                                'Storage' => '128GB',
                                'Colour' => 'Black',
                            ],
                            'description' => '128GB black smartphone.',
                            'specifications' => [
                                ['label' => 'Storage', 'value' => '128GB'],
                                ['label' => 'Colour', 'value' => 'Black'],
                            ],
                        ],
                        [
                            'name' => '128GB - Blue',
                            'sku' => 'MOB-SAM-009-128BL',
                            'price' => 18999,
                            'sale_price' => 17499,
                            'stock' => 3,
                            'attributes' => [
                                'Storage' => '128GB',
                                'Colour' => 'Blue',
                            ],
                            'description' => '128GB blue smartphone.',
                            'specifications' => [
                                ['label' => 'Storage', 'value' => '128GB'],
                                ['label' => 'Colour', 'value' => 'Blue'],
                            ],
                        ],
                    ],
                ],

                [
                    'name' => 'Wireless Neckband Earphones',
                    'sku' => 'AUD-NOI-010',
                    'category' => 'Audio',
                    'subcategory' => 'Neckbands',
                    'brand' => 'Noise',
                    'description' => 'Comfortable wireless neckband earphones for calls, music, commuting and everyday listening.',
                    'price' => 1999,
                    'sale_price' => 1399,
                    'stock' => 30,
                    'unit' => 'pcs',
                    'warranty' => '1 year',
                    'badge' => 'Value',
                    'colors' => ['Black', 'Blue'],
                    'specifications' => [
                        ['label' => 'Connectivity', 'value' => 'Bluetooth'],
                        ['label' => 'Type', 'value' => 'Wireless Neckband'],
                        ['label' => 'Microphone', 'value' => 'Built-in'],
                        ['label' => 'Usage', 'value' => 'Calls and Music'],
                    ],
                    'variants' => [
                        [
                            'name' => 'Black',
                            'sku' => 'AUD-NOI-010-BLK',
                            'price' => 1999,
                            'sale_price' => 1399,
                            'stock' => 18,
                            'attributes' => ['Colour' => 'Black'],
                            'description' => 'Black wireless neckband earphones.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Black'],
                            ],
                        ],
                        [
                            'name' => 'Blue',
                            'sku' => 'AUD-NOI-010-BLU',
                            'price' => 1999,
                            'sale_price' => 1399,
                            'stock' => 12,
                            'attributes' => ['Colour' => 'Blue'],
                            'description' => 'Blue wireless neckband earphones.',
                            'specifications' => [
                                ['label' => 'Colour', 'value' => 'Blue'],
                            ],
                        ],
                    ],
                ],
            ];

            /*
            |--------------------------------------------------------------------------
            | SAVE PRODUCTS AND VARIANTS
            |--------------------------------------------------------------------------
            */

            foreach ($products as $data) {
                $category = $categories[$data['category']];
                $subCategory = $subCategories[$data['subcategory']];
                $brand = $brands[$data['brand']];

                $product = Product::updateOrCreate(
                    ['sku' => $data['sku']],
                    [
                        'category_id' => $category->id,
                        'sub_category_id' => $subCategory->id,
                        'brand_id' => $brand->id,

                        'name' => $data['name'],
                        'slug' => Str::slug($data['name']),
                        'description' => $data['description'],

                        'price' => $data['price'],
                        'sale_price' => $data['sale_price'],
                        'stock' => $data['stock'],
                        'unit' => $data['unit'],

                        'warranty' => $data['warranty'],
                        'badge' => $data['badge'],

                        'colors' => $data['colors'],
                        'specifications' => $data['specifications'],

                        // Actual uploaded files are not created by this seeder.
                        'image' => null,
                        'gallery' => null,

                        'is_active' => true,
                    ]
                );

                /*
                 * Save variant records separately.
                 * The variant SKU is used as the unique matching key,
                 * so rerunning this seeder updates the demo variants.
                 */

                foreach ($data['variants'] as $index => $variant) {
                    DB::table('product_variants')->updateOrInsert(
                        ['sku' => $variant['sku']],
                        [
                            'product_id' => $product->id,
                            'name' => $variant['name'],
                            'price' => $variant['price'],
                            'sale_price' => $variant['sale_price'],
                            'stock' => $variant['stock'],
                            'attributes' => json_encode(
                                $variant['attributes']
                            ),
                            'description' => $variant['description'],
                            'specifications' => json_encode(
                                $variant['specifications']
                            ),
                            'image' => null,
                            'sort_order' => $index,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }
        });

        $this->command?->info('JSS Electronics demo data seeded successfully.');
        $this->command?->info('Categories, subcategories, brands, products and product variants are ready.');
    }
}
