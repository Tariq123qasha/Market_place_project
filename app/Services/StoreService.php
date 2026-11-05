<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Branch;

class StoreService
{
    /**
     * إنشاء متجر جديد
     */
    public function create(Branch $branch, array $data): Store
    {
        return Store::create([
            'branch_id' => $branch->id,
            'name' => $data['name'],
            'slug' => \Illuminate\Support\Str::slug($data['name']) . '-' . $branch->id,
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'status' => 'inactive',
        ]);
    }

    /**
     * الحصول على المتاجر المميزة
     */
    public function getFeatured(int $limit = 8)
    {
        return Store::with('branch')
            ->where('is_featured', true)
            ->where('status', 'active')
            ->take($limit)
            ->get();
    }
}