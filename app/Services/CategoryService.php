<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CategoryService
{
    /**
     * المجلد الهدف داخل public/.
     */
    private const IMAGE_DIR = 'category_image';

    /**
     * إنشاء تصنيف جديد.
     */
    public function create(array $data): Category
    {
        // ═══ رفع الصورة أولاً (إن وُجدت) ═══
        $imageName = null;
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $imageName = $this->uploadImage($data['image']);
        }

        $category = Category::create([
            'parent_id'       => $data['parent_id'] ?? null,
            'name'            => $data['name'],
            'slug'            => Str::slug($data['name']) . '-' . Str::random(4), // لمنع التكرار
            'description'     => $data['description'] ?? null,
            'image_url'       => $imageName, // ✅ نُخزّن الاسم فقط
            'commission_rate' => $data['commission_rate'] ?? null,
            'is_active'       => (bool) ($data['is_active'] ?? true),
            'depth'           => $data['parent_id']
                ? (Category::find($data['parent_id'])->depth + 1)
                : 0,
        ]);

        return $category;
    }

    /**
     * تحديث تصنيف.
     */
    public function update(Category $category, array $data): Category
    {
        $imageName = $category->getRawOriginal('image_url');

        // ═══ إذا رُفعت صورة جديدة ═══
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            // احذف القديمة
            $this->deleteImage($imageName);
            // ارفع الجديدة
            $imageName = $this->uploadImage($data['image']);
        }

        // ═══ إذا طُلب حذف الصورة ═══
        if (!empty($data['remove_image'])) {
            $this->deleteImage($imageName);
            $imageName = null;
        }

        $category->update([
            'parent_id'       => $data['parent_id'] ?? $category->parent_id,
            'name'            => $data['name'] ?? $category->name,
            'slug'            => !empty($data['name'])
                ? Str::slug($data['name']) . '-' . Str::random(4)
                : $category->slug,
            'description'     => $data['description'] ?? $category->description,
            'image_url'       => $imageName,
            'commission_rate' => $data['commission_rate'] ?? $category->commission_rate,
            'is_active'       => (bool) ($data['is_active'] ?? $category->is_active),
        ]);

        return $category;
    }

    /**
     * حذف تصنيف (مع نقل المنتجات).
     */
    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category) {
            // احذف الصورة من القرص
            $this->deleteImage($category->getRawOriginal('image_url'));

            // نقل المنتجات
            if ($category->products()->exists()) {
                $category->products()->update([
                    'category_id' => $category->parent_id ?? null,
                ]);
            }

            // نقل التصنيفات الفرعية
            if ($category->children()->exists()) {
                $category->children()->update(['parent_id' => $category->parent_id]);
            }

            $category->delete();
        });
    }

    /**
     * ✅ رفع صورة وحفظها في public/category_image/.
     */
    private function uploadImage(UploadedFile $file): string
    {
        $filename = $this->generateFilename($file);
        $targetPath = public_path(self::IMAGE_DIR);

        // تأكد من وجود المجلد
        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0755, true);
        }

        $file->move($targetPath, $filename);

        return $filename;
    }

    /**
     * ✅ حذف صورة من القرص.
     */
    private function deleteImage(?string $filename): void
    {
        if (empty($filename)) {
            return;
        }

        $path = public_path(self::IMAGE_DIR . '/' . $filename);
        if (file_exists($path)) {
            @unlink($path);
        }
    }

    /**
     * توليد اسم فريد للملف.
     */
    private function generateFilename(UploadedFile $file): string
    {
        return 'cat_' . date('Ymd_His') . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
    }
}