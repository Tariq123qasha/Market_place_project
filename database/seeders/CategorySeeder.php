<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * شجرة تصنيفات 4 مستويات:
     *  - Depth 0: 6 جذور رئيسية
     *  - Depth 1: ~15 تصنيف
     *  - Depth 2: ~25 تصنيف
     *  - Depth 3: ~10 تصنيف
     */
    public function run(): void
    {
        $tree = [
            // ═══════════════════════════════════════════════════════════
            // Level 0: إلكترونيات
            // ═══════════════════════════════════════════════════════════
            [
                'name' => 'إلكترونيات',
                'icon' => 'fa-laptop',
                'children' => [
                    [
                        'name' => 'الهواتف الذكية',
                        'children' => [
                            [
                                'name' => 'آيفون',
                                'children' => [
                                    ['name' => 'آيفون 15'],
                                    ['name' => 'آيفون 14'],
                                    ['name' => 'آيفون 13'],
                                ],
                            ],
                            [
                                'name' => 'سامسونج',
                                'children' => [
                                    ['name' => 'جالاكسي S'],
                                    ['name' => 'جالاكسي A'],
                                    ['name' => 'جالاكسي Z'],
                                ],
                            ],
                            [
                                'name' => 'شاومي',
                                'children' => [
                                    ['name' => 'ريدمي نوت'],
                                    ['name' => 'ريدمي'],
                                ],
                            ],
                            ['name' => 'هواوي'],
                            ['name' => 'أخرى'],
                        ],
                    ],
                    [
                        'name' => 'اللابتوبات',
                        'children' => [
                            ['name' => 'ماك بوك'],
                            ['name' => 'لابتوبات ويندوز'],
                            ['name' => 'لابتوبات ألعاب'],
                        ],
                    ],
                    [
                        'name' => 'الشاشات',
                        'children' => [
                            ['name' => 'شاشات 4K'],
                            ['name' => 'شاشات الألعاب'],
                            ['name' => 'شاشات احترافية'],
                        ],
                    ],
                    [
                        'name' => 'السماعات',
                        'children' => [
                            ['name' => 'سماعات رأس'],
                            ['name' => 'سماعات أذن'],
                            ['name' => 'سماعات لاسلكية'],
                        ],
                    ],
                    ['name' => 'الإكسسوارات'],
                    ['name' => 'الأجهزة اللوحية'],
                ],
            ],

            // ═══════════════════════════════════════════════════════════
            // Level 0: أزياء وموضة
            // ═══════════════════════════════════════════════════════════
            [
                'name' => 'أزياء وموضة',
                'icon' => 'fa-tshirt',
                'children' => [
                    [
                        'name' => 'أزياء رجالية',
                        'children' => [
                            ['name' => 'قمصان'],
                            ['name' => 'تي شيرت'],
                            ['name' => 'بناطيل'],
                            ['name' => 'جاكيتات'],
                            ['name' => 'أحذية رجالية'],
                        ],
                    ],
                    [
                        'name' => 'أزياء نسائية',
                        'children' => [
                            ['name' => 'فساتين'],
                            ['name' => 'بلوزات'],
                            ['name' => 'عبايات'],
                            ['name' => 'حقائب نسائية'],
                            ['name' => 'أحذية نسائية'],
                        ],
                    ],
                    [
                        'name' => 'أزياء أطفال',
                        'children' => [
                            ['name' => 'ملابس أولاد'],
                            ['name' => 'ملابس بنات'],
                            ['name' => 'أحذية أطفال'],
                        ],
                    ],
                    ['name' => 'إكسسوارات الموضة'],
                    ['name' => 'ساعات'],
                ],
            ],

            // ═══════════════════════════════════════════════════════════
            // Level 0: المنزل والمطبخ
            // ═══════════════════════════════════════════════════════════
            [
                'name' => 'المنزل والمطبخ',
                'icon' => 'fa-home',
                'children' => [
                    [
                        'name' => 'الأجهزة المنزلية',
                        'children' => [
                            ['name' => 'غسالات'],
                            ['name' => 'ثلاجات'],
                            ['name' => 'مكيفات'],
                            ['name' => 'مكانس كهربائية'],
                        ],
                    ],
                    [
                        'name' => 'الأثاث',
                        'children' => [
                            ['name' => 'كنب'],
                            ['name' => 'طاولات'],
                            ['name' => 'أسرّة'],
                            ['name' => 'خزائن'],
                        ],
                    ],
                    [
                        'name' => 'مستلزمات المطبخ',
                        'children' => [
                            ['name' => 'أواني الطهي'],
                            ['name' => 'أطباق وأكواب'],
                            ['name' => 'أجهزة مطبخ صغيرة'],
                        ],
                    ],
                    ['name' => 'مستلزمات الحمام'],
                    ['name' => 'ديكور المنزل'],
                ],
            ],

            // ═══════════════════════════════════════════════════════════
            // Level 0: رياضة ولياقة
            // ═══════════════════════════════════════════════════════════
            [
                'name' => 'رياضة ولياقة',
                'icon' => 'fa-dumbbell',
                'children' => [
                    [
                        'name' => 'ملابس رياضية',
                        'children' => [
                            ['name' => 'ملابس رياضية رجالية'],
                            ['name' => 'ملابس رياضية نسائية'],
                        ],
                    ],
                    [
                        'name' => 'أحذية رياضية',
                        'children' => [
                            ['name' => 'أحذية جري'],
                            ['name' => 'أحذية كرة قدم'],
                            ['name' => 'أحذية كرة سلة'],
                        ],
                    ],
                    [
                        'name' => 'معدات رياضية',
                        'children' => [
                            ['name' => 'أثقال ودمبل'],
                            ['name' => 'سجادات يوغا'],
                            ['name' => 'أجهزة لياقة منزلية'],
                        ],
                    ],
                    ['name' => 'رياضات خارجية'],
                ],
            ],

            // ═══════════════════════════════════════════════════════════
            // Level 0: ألعاب وترفيه
            // ═══════════════════════════════════════════════════════════
            [
                'name' => 'ألعاب وترفيه',
                'icon' => 'fa-gamepad',
                'children' => [
                    [
                        'name' => 'ألعاب أطفال',
                        'children' => [
                            ['name' => 'ألعاب تعليمية'],
                            ['name' => 'مكعبات بناء'],
                            ['name' => 'عرائس ودمى'],
                            ['name' => 'سيارات تحكم'],
                        ],
                    ],
                    [
                        'name' => 'ألعاب فيديو',
                        'children' => [
                            ['name' => 'بلايستيشن'],
                            ['name' => 'إكس بوكس'],
                            ['name' => 'نينتندو'],
                            ['name' => 'ألعاب PC'],
                        ],
                    ],
                    ['name' => 'ألعاب لوحية'],
                    ['name' => 'ألعاب خارجية'],
                ],
            ],

            // ═══════════════════════════════════════════════════════════
            // Level 0: الجمال والعطور
            // ═══════════════════════════════════════════════════════════
            [
                'name' => 'الجمال والعطور',
                'icon' => 'fa-spray-can',
                'children' => [
                    [
                        'name' => 'العطور',
                        'children' => [
                            ['name' => 'عطور رجالية'],
                            ['name' => 'عطور نسائية'],
                            ['name' => 'عطور مشتركة'],
                        ],
                    ],
                    [
                        'name' => 'العناية بالبشرة',
                        'children' => [
                            ['name' => 'كريمات مرطبة'],
                            ['name' => 'واقي شمس'],
                            ['name' => 'غسول وجه'],
                        ],
                    ],
                    [
                        'name' => 'المكياج',
                        'children' => [
                            ['name' => 'أحمر شفاه'],
                            ['name' => 'كريم أساس'],
                            ['name' => 'ماسكارا'],
                        ],
                    ],
                    ['name' => 'العناية بالشعر'],
                    ['name' => 'العناية الشخصية'],
                ],
            ],
        ];

        DB::transaction(function () use ($tree) {
            $rootPosition = 0;
            foreach ($tree as $rootNode) {
                $this->createNode($rootNode, null, 0, $rootPosition);
                $rootPosition++;
            }
        });

        $this->reportSummary();
    }

    /**
     * إنشاء عقدة تصنيف + أطفالها (recursive)
     */
    private function createNode(array $node, ?int $parentId, int $depth, int $position): Category
    {
        $slug = $this->makeUniqueSlug($node['name'], $parentId);
        $icon = $node['icon'] ?? 'fa-folder';

        $category = Category::firstOrCreate(
            [
                'name'      => $node['name'],
                'parent_id' => $parentId,
            ],
            [
                'slug'        => $slug,
                'description' => "تصنيف: {$node['name']}",
                'image_url'   => "https://placehold.co/400x400/6366f1/ffffff?text=" . urlencode(mb_substr($node['name'], 0, 8)),
                'is_active'   => true,
                'depth'       => $depth,
                'position'    => $position,
            ]
        );

        // Create children
        if (!empty($node['children'])) {
            $childPosition = 0;
            foreach ($node['children'] as $childNode) {
                $this->createNode($childNode, $category->id, $depth + 1, $childPosition);
                $childPosition++;
            }
        }

        return $category;
    }

    /**
     * توليد slug فريد (يدعم العربية)
     */
    private function makeUniqueSlug(string $name, ?int $parentId): string
    {
        // Try standard slug first (works for Latin)
        $slug = Str::slug($name);

        // Fallback for Arabic/other scripts
        if (empty($slug)) {
            $slug = 'cat-' . substr(md5($name . microtime() . $parentId), 0, 10);
        }

        // Ensure uniqueness
        $base = $slug;
        $i = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /**
     * تقرير الإحصاءات
     */
    private function reportSummary(): void
    {
        $stats = Category::selectRaw('depth, COUNT(*) as total')
            ->groupBy('depth')
            ->orderBy('depth')
            ->pluck('total', 'depth')
            ->toArray();

        $this->command->info('✅ Categories seeded: ' . Category::count());
        foreach ($stats as $depth => $count) {
            $indent = str_repeat('  ', $depth);
            $this->command->info("{$indent}├─ Depth {$depth}: {$count} categories");
        }
    }
}