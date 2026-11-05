<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttributeSeeder extends Seeder
{
    /**
     * إنشاء:
     *  - 8 خصائص (color, size, material, weight, warranty, storage, screen_size, gender)
     *  - ~45 قيمة لهذه الخصائص
     *  - ربط بالتصنيفات المناسبة (category_attribute)
     *  - ربط كل منتج بخصائصه (product_attribute_values)
     */
    public function run(): void
    {
        DB::transaction(function () {
            $attributes = $this->createAttributes();
            $this->attachAttributesToCategories($attributes);
            $this->attachAttributesToProducts($attributes);
        });

        $this->reportSummary();
    }

    // ══════════════════════════════════════════════════════════════
    // 1) Create attributes + values
    // ══════════════════════════════════════════════════════════════
    private function createAttributes(): array
    {
        $attributesData = [
            // ─── Color ───
            [
                'name'             => 'اللون',
                'slug'             => 'color',
                'type'             => 'color',
                'measurement_unit' => null,
                'is_filterable'    => true,
                'is_comparable'    => true,
                'is_variant'       => true,
                'values' => [
                    ['value' => 'أحمر',    'color_hex' => '#EF4444'],
                    ['value' => 'أزرق',    'color_hex' => '#3B82F6'],
                    ['value' => 'أسود',    'color_hex' => '#000000'],
                    ['value' => 'أبيض',    'color_hex' => '#FFFFFF'],
                    ['value' => 'أخضر',    'color_hex' => '#10B981'],
                    ['value' => 'رمادي',   'color_hex' => '#6B7280'],
                    ['value' => 'بيج',     'color_hex' => '#D4C5A9'],
                    ['value' => 'بني',     'color_hex' => '#8B4513'],
                ],
            ],

            // ─── Size ───
            [
                'name'             => 'المقاس',
                'slug'             => 'size',
                'type'             => 'select',
                'is_filterable'    => true,
                'is_comparable'    => true,
                'is_variant'       => true,
                'values' => [
                    ['value' => 'XS'],
                    ['value' => 'S'],
                    ['value' => 'M'],
                    ['value' => 'L'],
                    ['value' => 'XL'],
                    ['value' => 'XXL'],
                    ['value' => '3XL'],
                    ['value' => '4XL'],
                ],
            ],

            // ─── Material ───
            [
                'name'             => 'المادة',
                'slug'             => 'material',
                'type'             => 'select',
                'is_filterable'    => true,
                'is_comparable'    => true,
                'is_variant'       => false,
                'values' => [
                    ['value' => 'قطن'],
                    ['value' => 'بوليستر'],
                    ['value' => 'جلد طبيعي'],
                    ['value' => 'جلد صناعي'],
                    ['value' => 'حرير'],
                    ['value' => 'صوف'],
                    ['value' => 'كتان'],
                    ['value' => 'ستانلس ستيل'],
                ],
            ],

            // ─── Weight ───
            [
                'name'             => 'الوزن',
                'slug'             => 'weight',
                'type'             => 'number',
                'measurement_unit' => 'جرام',
                'is_filterable'    => false,
                'is_comparable'    => true,
                'is_variant'       => false,
                'values' => [
                    ['value' => '100'],
                    ['value' => '250'],
                    ['value' => '500'],
                    ['value' => '1000'],
                ],
            ],

            // ─── Warranty ───
            [
                'name'             => 'الضمان',
                'slug'             => 'warranty',
                'type'             => 'select',
                'is_filterable'    => true,
                'is_comparable'    => true,
                'is_variant'       => false,
                'values' => [
                    ['value' => '3 أشهر'],
                    ['value' => '6 أشهر'],
                    ['value' => 'سنة واحدة'],
                    ['value' => 'سنتان'],
                    ['value' => '3 سنوات'],
                ],
            ],

            // ─── Storage ───
            [
                'name'             => 'سعة التخزين',
                'slug'             => 'storage',
                'type'             => 'select',
                'is_filterable'    => true,
                'is_comparable'    => true,
                'is_variant'       => true,
                'values' => [
                    ['value' => '64GB'],
                    ['value' => '128GB'],
                    ['value' => '256GB'],
                    ['value' => '512GB'],
                    ['value' => '1TB'],
                    ['value' => '2TB'],
                ],
            ],

            // ─── Screen Size ───
            [
                'name'             => 'حجم الشاشة',
                'slug'             => 'screen_size',
                'type'             => 'select',
                'measurement_unit' => 'بوصة',
                'is_filterable'    => true,
                'is_comparable'    => true,
                'is_variant'       => false,
                'values' => [
                    ['value' => '6.1'],
                    ['value' => '6.5'],
                    ['value' => '6.7'],
                    ['value' => '13.3'],
                    ['value' => '14'],
                    ['value' => '15.6'],
                    ['value' => '27'],
                    ['value' => '32'],
                ],
            ],

            // ─── Gender ───
            [
                'name'             => 'الجنس',
                'slug'             => 'gender',
                'type'             => 'select',
                'is_filterable'    => true,
                'is_comparable'    => false,
                'is_variant'       => false,
                'values' => [
                    ['value' => 'رجالي'],
                    ['value' => 'نسائي'],
                    ['value' => 'للجنسين'],
                    ['value' => 'أطفال'],
                ],
            ],
        ];

        $created = [];

        foreach ($attributesData as $idx => $data) {
            $attribute = Attribute::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'name'             => $data['name'],
                    'description'      => "خصيصة: {$data['name']}",
                    'type'             => $data['type'],
                    'measurement_unit' => $data['measurement_unit'] ?? null,
                    'is_filterable'    => $data['is_filterable'],
                    'is_comparable'    => $data['is_comparable'],
                    'is_variant'       => $data['is_variant'],
                    'is_required'      => false,
                    'is_active'        => true,
                    'position'         => $idx + 1,
                ]
            );

            // Create values
            foreach ($data['values'] as $valueIdx => $valueData) {
                AttributeValue::firstOrCreate(
                    [
                        'attribute_id' => $attribute->id,
                        'value'        => $valueData['value'],
                    ],
                    [
                        'slug'        => Str::slug($valueData['value']) ?: 'val-' . Str::random(6),
                        'color_hex'   => $valueData['color_hex'] ?? null,
                        'position'    => $valueIdx + 1,
                        'is_active'   => true,
                    ]
                );
            }

            $created[$data['slug']] = $attribute;
        }

        return $created;
    }

    // ══════════════════════════════════════════════════════════════
    // 2) Attach attributes to categories
    // ══════════════════════════════════════════════════════════════
    private function attachAttributesToCategories(array $attributes): void
    {
        // Mapping: category slug → attribute slugs
        $mapping = [
            // Electronics
            'phones-smartphones'              => ['color', 'storage', 'screen_size', 'warranty'],
            'laptops'                          => ['color', 'storage', 'screen_size', 'warranty'],
            'tablets'                          => ['color', 'storage', 'screen_size', 'warranty'],
            'headphones'                       => ['color', 'warranty'],
            'screens'                          => ['screen_size', 'warranty'],

            // Fashion
            'fashion-men'                      => ['color', 'size', 'material', 'gender'],
            'fashion-women'                    => ['color', 'size', 'material', 'gender'],
            'fashion-kids'                     => ['color', 'size', 'material'],
            'shoes'                            => ['color', 'size', 'material'],
            'bags'                             => ['color', 'material'],

            // Home
            'home-appliances'                  => ['color', 'weight', 'warranty'],
            'furniture'                        => ['color', 'material'],
            'kitchen'                          => ['color', 'material'],

            // Sports
            'sports'                           => ['color', 'size'],
            'sports-shoes'                     => ['color', 'size'],

            // Beauty
            'perfumes'                         => ['gender'],
        ];

        $created = 0;

        foreach ($mapping as $categorySlug => $attributeSlugs) {
            $category = Category::where('slug', $categorySlug)->first();
            if (!$category) {
                continue;
            }

            foreach ($attributeSlugs as $position => $attrSlug) {
                $attribute = $attributes[$attrSlug] ?? null;
                if (!$attribute) {
                    continue;
                }

                // Check if relation already exists
                $exists = DB::table('category_attribute')
                    ->where('category_id', $category->id)
                    ->where('attribute_id', $attribute->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('category_attribute')->insert([
                    'category_id'          => $category->id,
                    'attribute_id'         => $attribute->id,
                    'is_required_override' => false,
                    'position'             => $position + 1,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ]);

                $created++;
            }
        }

        $this->command->info("   → Category-attribute links: {$created}");
    }

    // ══════════════════════════════════════════════════════════════
    // 3) Attach attributes to products
    // ══════════════════════════════════════════════════════════════
    private function attachAttributesToProducts(array $attributes): void
    {
        $products = Product::all();
        if ($products->isEmpty()) {
            $this->command->info('   → No products yet — will be attached in ProductSeeder');
            return;
        }

        $created = 0;

        foreach ($products as $product) {
            // Get product's category
            $category = $product->category;
            if (!$category) continue;

            // Get attributes for this category
            $categoryAttributes = DB::table('category_attribute')
                ->where('category_id', $category->id)
                ->pluck('attribute_id')
                ->toArray();

            if (empty($categoryAttributes)) {
                continue;
            }

            foreach ($categoryAttributes as $attributeId) {
                // Skip if already exists
                $exists = ProductAttributeValue::where('product_id', $product->id)
                    ->where('attribute_id', $attributeId)
                    ->exists();

                if ($exists) continue;

                // Pick random value
                $value = AttributeValue::where('attribute_id', $attributeId)
                    ->inRandomOrder()
                    ->first();

                if (!$value) continue;

                ProductAttributeValue::create([
                    'product_id'         => $product->id,
                    'attribute_id'       => $attributeId,
                    'attribute_value_id' => $value->id,
                    'custom_value'       => null,
                ]);

                $created++;
            }
        }

        $this->command->info("   → Product-attribute values: {$created}");
    }

    // ══════════════════════════════════════════════════════════════
    // Report
    // ══════════════════════════════════════════════════════════════
    private function reportSummary(): void
    {
        $this->command->info('✅ Attributes seeded:');
        $this->command->table(
            ['Entity', 'Count'],
            [
                ['Attributes',                  Attribute::count()],
                ['Attribute values',            AttributeValue::count()],
                ['Category-attribute links',    DB::table('category_attribute')->count()],
                ['Product-attribute values',    ProductAttributeValue::count()],
            ]
        );
    }
}