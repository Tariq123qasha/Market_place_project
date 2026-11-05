<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class BrandService
{
    private const IMAGE_DIR = 'brand_image';

    public function create(array $data): Brand
    {
        $logoName = null;
        if (isset($data['logo']) && $data['logo'] instanceof UploadedFile) {
            $logoName = $this->uploadImage($data['logo']);
        }

        return Brand::create([
            'name'              => $data['name'],
            'slug'              => Str::slug($data['name']) . '-' . Str::random(4),
            'description'       => $data['description'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'logo_url'          => $logoName,
            'website'           => $data['website'] ?? null,
            'is_active'         => (bool) ($data['is_active'] ?? true),
            'is_featured'       => (bool) ($data['is_featured'] ?? false),
        ]);
    }

    public function update(Brand $brand, array $data): Brand
    {
        $logoName = $brand->getRawOriginal('logo_url');

        if (isset($data['logo']) && $data['logo'] instanceof UploadedFile) {
            $this->deleteImage($logoName);
            $logoName = $this->uploadImage($data['logo']);
        }

        if (!empty($data['remove_logo'])) {
            $this->deleteImage($logoName);
            $logoName = null;
        }

        $brand->update([
            'name'              => $data['name'] ?? $brand->name,
            'slug'              => !empty($data['name'])
                ? Str::slug($data['name']) . '-' . Str::random(4)
                : $brand->slug,
            'description'       => $data['description'] ?? $brand->description,
            'short_description' => $data['short_description'] ?? $brand->short_description,
            'logo_url'          => $logoName,
            'website'           => $data['website'] ?? $brand->website,
            'is_active'         => (bool) ($data['is_active'] ?? $brand->is_active),
            'is_featured'       => (bool) ($data['is_featured'] ?? $brand->is_featured),
        ]);

        return $brand;
    }

    public function delete(Brand $brand): void
    {
        $this->deleteImage($brand->getRawOriginal('logo_url'));
        $brand->delete();
    }

    private function uploadImage(UploadedFile $file): string
    {
        $filename = 'brand_' . date('Ymd_His') . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $targetPath = public_path(self::IMAGE_DIR);

        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0755, true);
        }

        $file->move($targetPath, $filename);
        return $filename;
    }

    private function deleteImage(?string $filename): void
    {
        if (empty($filename)) return;

        $path = public_path(self::IMAGE_DIR . '/' . $filename);
        if (file_exists($path)) {
            @unlink($path);
        }
    }
}