<?php

namespace App\Http\Requests\Delivery\Agent;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'photos'            => ['required', 'array', 'min:1', 'max:5'],

            // ✅ يدعم حالتين:
            // 1) Base64 data URI (من الكاميرا): photos[0][url]
            // 2) UploadedFile: photos[0]
            'photos.*.url'      => ['required_without:photos.*', 'nullable', 'string'],  // ← حُذف max:500
            'photos.*.type'     => ['nullable', 'string', 'in:product,door,building,plate,other'],
            'photos.*.size_kb'  => ['nullable', 'integer', 'min:0', 'max:20480'],   // 20MB
        ];
    }

    public function messages(): array
    {
        return [
            'photos.required'          => 'يجب إرفاق صورة واحدة على الأقل',
            'photos.array'             => 'صيغة الصور غير صحيحة',
            'photos.min'               => 'يجب إرفاق صورة واحدة على الأقل',
            'photos.max'               => 'لا يمكن رفع أكثر من 5 صور',
            'photos.*.url.required_without' => 'الصورة فارغة',
            'photos.*.type.in'         => 'نوع الصورة غير مدعوم',
        ];
    }
}