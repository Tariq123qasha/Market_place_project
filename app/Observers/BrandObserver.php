<?php

namespace App\Observers;

use App\Models\Brand;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BrandObserver
{
    public function saved(Brand $brand): void
    {
        $this->invalidate();
    }

    public function deleted(Brand $brand): void
    {
        $this->invalidate();
    }

    public function restored(Brand $brand): void
    {
        $this->invalidate();
    }

    protected function invalidate(): void
    {
        $keys = [
            'navbar_data_v3',           // الماركات في الرئيسية
            'frontend.brands.ids',      // صفحة المنتجات
            'frontend.brands.active',   // احتياط
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }

        Log::info('Brand cache invalidated');
    }
}