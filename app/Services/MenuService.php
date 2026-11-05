<?php
// app/Services/MenuService.php

namespace App\Services;

use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Support\Facades\Cache;

class MenuService
{
    /**
     * توليد HTML لقائمة معينة (مع الكاش).
     */
    public function render(string $menuCode): string
    {
        $locale = app()->getLocale();
        $cacheKey = "menu_html:{$menuCode}:{$locale}";

        return Cache::remember($cacheKey, 86400, function () use ($menuCode) {
            $menu = Menu::where('code', $menuCode)
                ->where('is_active', true)
                ->first();

            if (!$menu) {
                return '';
            }

            $items = $menu->items()
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->orderBy('position')
                ->with('children')
                ->get();

            return $this->buildMenuHtml($items);
        });
    }

    /**
     * بناء HTML للقائمة (بشكل تكراري).
     */
    protected function buildMenuHtml($items, bool $isSub = false): string
    {
        $html = $isSub ? '<ul class="submenu">' : '<ul class="menu">';

        foreach ($items as $item) {
            $hasChildren = $item->children->isNotEmpty();
            $url = $this->resolveUrl($item);

            $html .= '<li class="' . ($hasChildren ? 'has-submenu' : '') . '">';
            $html .= '<a href="' . $url . '" target="' . $item->target . '">' . $item->title . '</a>';

            if ($hasChildren) {
                $html .= $this->buildMenuHtml($item->children, true);
            }

            $html .= '</li>';
        }

        $html .= '</ul>';

        return $html;
    }

    /**
     * استخراج الرابط الصحيح حسب نوع العنصر.
     */
    protected function resolveUrl(MenuItem $item): string
    {
        return match ($item->type) {
            'page' => route('page.show', $item->reference_id),
            'category' => route('products.index', ['category_id' => $item->reference_id]),
            'brand' => route('products.index', ['brand_id' => $item->reference_id]),
            'link' => $item->url ?? '#',
            default => '#',
        };
    }

    /**
     * مسح كاش قائمة معينة.
     */
    public function flushMenuCache(string $menuCode): void
    {
        $locales = ['ar', 'en']; // أو حسب اللغات المدعومة
        foreach ($locales as $locale) {
            Cache::forget("menu_html:{$menuCode}:{$locale}");
        }
    }
}