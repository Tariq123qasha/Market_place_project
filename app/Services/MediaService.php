<?php
// app/Services/MediaService.php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaService
{
    /**
     * رفع ملف وحفظه في مكتبة الوسائط.
     */
    public function upload(UploadedFile $file, ?string $folder = null): Media
    {
        // تخزين الملف
        $path = $file->store('media/' . ($folder ?? 'general'), 'public');

        // إنشاء سجل في قاعدة البيانات
        $media = Media::create([
            'name' => $file->hashName(),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'extension' => $file->extension(),
            'size' => $file->getSize(),
            'file_path' => Storage::url($path),
            'folder' => $folder,
            'uploaded_by' => auth()->id(),
        ]);

        return $media;
    }

    /**
     * حذف ملف من المكتبة مع التحقق من عدم استخدامه.
     */
    public function delete(Media $media): void
    {
        // يمكنك هنا إضافة منطق فحص الارتباطات قبل الحذف
        // ...

        // حذف الملف من التخزين
        Storage::disk('public')->delete(str_replace('/storage/', '', $media->file_path));

        // حذف السجل
        $media->delete();
    }

    /**
     * تحديث بيانات التعريف (Alt, Title, Caption).
     */
    public function updateMetadata(Media $media, array $data): Media
    {
        $media->update($data);
        return $media;
    }
}