<?php
// app/Services/PageService.php

namespace App\Services;

use App\Models\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PageService
{
    /**
     * جلب صفحة منشورة عبر Slug مع الكاش.
     */
    public function findBySlug(string $slug): ?Page
    {
        return Cache::remember("page:{$slug}", 86400, function () use ($slug) {
            return Page::where('slug', $slug)
                ->where('status', 'published')
                ->first();
        });
    }

    /**
     * إنشاء أو تحديث صفحة مع ضمان Slug فريد.
     */
    public function save(array $data, ?Page $page = null): Page
    {
        $page = $page ?? new Page();
        $page->fill($data);

        // تعيين slug تلقائيًا إذا لم يتم تمريره
        if (empty($page->slug)) {
            $page->slug = Str::slug($page->title);
        }

        // ضمان أن slug فريد بإضافة لاحقة رقمية عند التكرار
        $baseSlug = $page->slug;
        $counter = 1;
        while (Page::where('slug', $page->slug)->where('id', '!=', $page->id)->exists()) {
            $page->slug = $baseSlug . '-' . $counter++;
        }

        // تعيين تاريخ النشر عند النشر
        if ($page->status === 'published' && !$page->published_at) {
            $page->published_at = now();
        }

        $page->save();

        // مسح الكاش المتعلق بالصفحة والقوائم
        Cache::forget("page:{$page->slug}");
        Cache::forget('pages_navigation');

        return $page;
    }

    /**
     * جلب الصفحات المنشورة للاستخدام في القوائم.
     */
    public function getForNavigation(): Collection
    {
        return Cache::remember('pages_navigation', 86400, function () {
            return Page::where('status', 'published')
                ->select('id', 'title', 'slug')
                ->orderBy('position')
                ->get();
        });
    }

    /**
     * حذف صفحة (مع منع حذف الصفحات الإلزامية).
     */
    public function delete(Page $page): void
    {
        if ($page->is_system_page) {
            throw new \Exception('لا يمكن حذف صفحة قانونية إلزامية');
        }

        $page->delete();

        Cache::forget("page:{$page->slug}");
        Cache::forget('pages_navigation');
    }
}