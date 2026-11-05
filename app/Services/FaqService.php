<?php
// app/Services/FaqService.php

namespace App\Services;

use App\Models\FaqSection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class FaqService
{
    /**
     * جلب الأقسام النشطة مع أسئلتها (مع الكاش).
     */
    public function getActiveSectionsWithFaqs(): Collection
    {
        return Cache::remember('faq_sections_active', 3600, function () {
            return FaqSection::with(['faqs' => function ($query) {
                $query->where('is_active', true)->orderBy('position');
            }])
            ->where('is_active', true)
            ->orderBy('position')
            ->get();
        });
    }

    /**
     * مسح كاش الأسئلة الشائعة.
     */
    public function flushFaqCache(): void
    {
        Cache::forget('faq_sections_active');
    }
}