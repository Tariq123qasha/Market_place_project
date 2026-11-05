<?php

namespace App\Observers;

use App\Models\Category;
use Illuminate\Support\Facades\Cache;

class CategoryObserver
{
    public function saved(Category $category): void
    {
        $this->invalidate();
    }

    public function deleted(Category $category): void
    {
        $this->invalidate();
    }
protected function invalidate(): void
{
    Cache::forget('navbar_data_v3');
    Cache::forget('frontend.categories.ids');
    Cache::forget('home.categories.ids');
}
}