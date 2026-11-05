<?php

namespace App\Services\Delivery;

use App\Enums\Delivery\ProofType;
use App\Exceptions\Delivery\PodException;
use App\Models\DeliveryProof;
use App\Models\DeliveryTask;
use App\Models\VerificationCode;
use App\Support\Maps\DTO\Coordinate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * PodService — إثبات التسليم (Proof of Delivery).
 *
 * يدعم 7 طرق: توقيع، صورة، OTP، هوية، QR، جار، شركة.
 */
class PodService
{
    // ═══════════════════════════════════════════════════════════════
    // 1) بدء العملية
    // ═══════════════════════════════════════════════════════════════

    /**
     * بدء عملية POD — إنشاء سجل فارغ.
     */
    public function initiate(
        DeliveryTask $task,
        ProofType $type,
        float $lat,
        float $lng,
        ?int $accuracy = null
    ): DeliveryProof {
        if ($task->proof()->exists()) {
            throw PodException::alreadyExists();
        }

        return DeliveryProof::create([
            'task_id'        => $task->id,
            'proof_type'     => $type->value,
            'lat'            => $lat,
            'lng'            => $lng,
            'accuracy_m'     => $accuracy,
            'captured_at'    => now(),
            'status'         => 'pending',
            'integrity_hash' => $this->makeIntegrityHash($task, $type, $lat, $lng),
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // 2) التوقيع
    // ═══════════════════════════════════════════════════════════════

    /**
     * إضافة توقيع.
     */
    public function submitSignature(DeliveryProof $proof, string $signatureBase64): DeliveryProof
    {
        $proof->update([
            'signature_data' => $signatureBase64,
            'integrity_hash' => $this->makeIntegrityHash(
                $proof->task,
                $proof->proof_type,
                $proof->lat,
                $proof->lng,
                $signatureBase64,
            ),
        ]);

        return $proof->fresh();
    }

    // ═══════════════════════════════════════════════════════════════
    // 3) الصور
    // ═══════════════════════════════════════════════════════════════

    /**
     * ✅ حفظ صور إثبات التسليم.
     *
     * يدعم:
     *  - UploadedFile (رفع ملف عادي)
     *  - Base64 data URI (من canvas الكاميرا)
     *  - تخزين آمن مع تحقق النوع والحجم
     *
     * @param  array  $photos  مصفوفة الصور [['url' => ..., 'type' => ...], ...]
     */
    public function submitPhotos(DeliveryProof $proof, array $photos): void
    {
        if (empty($photos)) {
            throw new \DomainException('لا توجد صور لإثبات التسليم');
        }

        // ═══ 1. جلب الصور الحالية ═══
        $existing = $proof->photos ?? [];
        if (!is_array($existing)) {
            $existing = [];
        }

        $newEntries = [];

        // ═══ 2. معالجة كل صورة ═══
        foreach ($photos as $index => $photo) {
            $path = null;
            $type = 'product';

            // 2.1 استخراج النوع
            if (is_array($photo) && isset($photo['type'])) {
                $type = in_array(
                    $photo['type'],
                    ['product', 'door', 'building', 'plate', 'other'],
                    true
                ) ? $photo['type'] : 'product';
            }

            // 2.2 الحالة A: UploadedFile
            if ($photo instanceof UploadedFile) {
                $path = $this->storeUploadedPhoto($photo);

            // 2.3 الحالة B: Base64 data URI
            } elseif (is_array($photo) && !empty($photo['url'])) {
                $path = $this->storeBase64Photo($photo['url']);

            // 2.4 الحالة C: string مباشر
            } elseif (is_string($photo) && !empty($photo)) {
                $path = $this->storeBase64Photo($photo);

            // 2.5 صيغة غير معروفة
            } else {
                Log::warning('POD submitPhotos: صيغة صورة غير معروفة', [
                    'proof_id' => $proof->id,
                    'index'    => $index,
                    'type'     => gettype($photo),
                ]);
                continue;
            }

            // 2.6 فشل التخزين
            if (!$path) {
                Log::warning('POD submitPhotos: فشل تخزين صورة', [
                    'proof_id' => $proof->id,
                    'index'    => $index,
                ]);
                continue;
            }

            // 2.7 أضف للـ entries
            $newEntries[] = [
                'path'        => $path,
                'type'        => $type,
                'uploaded_at' => now()->toIso8601String(),
                'size_kb'     => is_array($photo) && isset($photo['size_kb'])
                    ? (int) $photo['size_kb']
                    : null,
            ];
        }

        // ═══ 3. لو لم تُخزَّن أي صورة ═══
        if (empty($newEntries)) {
            throw new \DomainException('فشل حفظ جميع الصور — تحقق من الصيغة والحجم');
        }

        // ═══ 4. تحديث proof.photos ═══
        $proof->update([
            'photos' => array_merge($existing, $newEntries),
        ]);

        // ═══ 5. تسجيل النجاح ═══
        Log::info('POD photos saved', [
            'proof_id'    => $proof->id,
            'task_id'     => $proof->task_id,
            'new_count'   => count($newEntries),
            'total_count' => count($proof->photos),
            'paths'       => array_column($newEntries, 'path'),
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // 4) OTP
    // ═══════════════════════════════════════════════════════════════

    /**
     * إرسال OTP للعميل.
     */
   public function sendOtp(DeliveryProof $proof, string $channel = 'sms'): void
    {
        $task     = $proof->task;
        $customer = $task->customer;

        if (!$customer?->user?->phone) {
            Log::warning('POD OTP: لا يوجد جوال', ['task_id' => $task->id]);
            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $ttl  = config('delivery.pod_otp_ttl_minutes', 5);

        $proof->update([
            'otp_code_hash' => Hash::make($code),
            'otp_verified'  => false,
        ]);

        VerificationCode::create([
            'user_id'     => $customer->user_id,
            'type' => 'phone_verification',
            'channel'     => $channel,
            'destination' => $customer->user->phone,
            'code'        => $code,
            'expires_at'  => now()->addMinutes($ttl),
        ]);

        // الإرسال الفعلي عبر Job
        Log::info("POD OTP للطلب {$task->task_number}");
    }

    /**
     * التحقق من OTP.
     */
    public function verifyOtp(DeliveryProof $proof, string $code): bool
    {
        if (!$proof->otp_code_hash) {
            throw PodException::invalidOtp();
        }

        if (!Hash::check($code, $proof->otp_code_hash)) {
            throw PodException::invalidOtp();
        }

        $proof->update([
            'otp_verified'    => true,
            'otp_verified_at' => now(),
        ]);

        return true;
    }

    // ═══════════════════════════════════════════════════════════════
    // 5) بيانات المستلم
    // ═══════════════════════════════════════════════════════════════

    /**
     * بيانات المستلم (للطلبات عالية القيمة).
     */
    public function submitRecipient(DeliveryProof $proof, array $recipient): DeliveryProof
    {
        $proof->update([
            'recipient_name'      => $recipient['name'] ?? null,
            'recipient_id_number' => $recipient['id_number'] ?? null,
            'recipient_id_image'  => $recipient['id_image'] ?? null,
            'recipient_relation'  => $recipient['relation'] ?? null,
        ]);

        return $proof->fresh();
    }

    // ═══════════════════════════════════════════════════════════════
    // 6) الإكمال
    // ═══════════════════════════════════════════════════════════════

    /**
     * إكمال POD — التحقق النهائي.
     */
  public function complete(DeliveryProof $proof): DeliveryProof
{
    $task = $proof->task;

    // ═══════════════════════════════════════════════════════════════
    // ⚠️ Distance Check — configurable, off by default in local
    // ═══════════════════════════════════════════════════════════════
    $enforceDistance = config('delivery.pod_enforce_distance', false);

    if ($enforceDistance && $proof->lat && $proof->lng) {
        $distanceM    = $this->distanceToTask($proof->lat, $proof->lng, $task);
        $maxDistanceM = (int) config('delivery.pod_max_distance_meters', 500);

        if ($distanceM > $maxDistanceM) {
            Log::warning('❌ POD wrong location', [
                'task_id'    => $task->id,
                'distance_m' => $distanceM,
                'max_allowed'=> $maxDistanceM,
            ]);
            throw PodException::wrongLocation($distanceM);
        }
    } else {
        Log::info('ℹ️ POD distance check SKIPPED', [
            'task_id'    => $task->id,
            'enforce'    => $enforceDistance,
            'proof_lat'  => $proof->lat,
            'proof_lng'  => $proof->lng,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // Completeness Check
    // ═══════════════════════════════════════════════════════════════
    if (!$proof->isComplete()) {
        Log::warning('❌ POD incomplete', [
            'task_id' => $task->id,
            'proof'   => [
                'signature'    => !empty($proof->signature_data),
                'photos_count' => count($proof->photos ?? []),
                'otp_verified' => $proof->otp_verified,
            ],
        ]);
        throw PodException::incomplete();
    }

    // ═══════════════════════════════════════════════════════════════
    // Mark verified + deliver
    // ═══════════════════════════════════════════════════════════════
    $proof->update([
        'status'      => 'verified',
        'verified_at' => now(),
    ]);

    Log::info('✅ POD verified — calling markDelivered', [
        'task_id'  => $task->id,
        'proof_id' => $proof->id,
    ]);

    app(DeliveryTaskService::class)->markDelivered($task, $proof->toArray());

    Log::info('✅ POD complete — task delivered', [
        'task_id' => $task->id,
    ]);

    return $proof->fresh();
}

    // ═══════════════════════════════════════════════════════════════
    // Private Helpers
    // ═══════════════════════════════════════════════════════════════

    /**
     * ✅ تخزين صورة من UploadedFile.
     */
    protected function storeUploadedPhoto(UploadedFile $file): ?string
    {
        // 1. تحقق من الحجم (5MB)
        if ($file->getSize() > 5 * 1024 * 1024) {
            Log::warning('POD photo too large', ['size' => $file->getSize()]);
            return null;
        }

        // 2. تحقق من النوع
        $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedMimes, true)) {
            Log::warning('POD photo invalid mime', ['mime' => $file->getMimeType()]);
            return null;
        }

        // 3. خزّن
        try {
            return $file->store('delivery/proofs', 'public');
        } catch (\Throwable $e) {
            Log::error('POD photo store failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * ✅ تخزين صورة من Base64 data URI.
     *
     * يقبل:
     *  - data:image/jpeg;base64,/9j/4AAQ...
     *  - data:image/png;base64,iVBORw0...
     *
     * @return string|null  المسار النسبي داخل storage/app/public
     */
    protected function storeBase64Photo(string $dataUri): ?string
    {
        // 1. تحقق من الصيغة
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUri, $matches)) {
            Log::warning('POD base64: صيغة غير صالحة', [
                'prefix' => substr($dataUri, 0, 60),
            ]);
            return null;
        }

        $extension = strtolower($matches[1]);
        if ($extension === 'jpg') {
            $extension = 'jpeg';
        }
        $base64Data = $matches[2];

        // 2. فك التشفير
        $binary = base64_decode($base64Data, true);

        if ($binary === false || strlen($binary) === 0) {
            Log::warning('POD base64: فك التشفير فشل');
            return null;
        }

        // 3. تحقق من الحجم (5MB)
        if (strlen($binary) > 5 * 1024 * 1024) {
            Log::warning('POD base64: حجم كبير جداً', ['size' => strlen($binary)]);
            return null;
        }

        // 4. تحقق من أن الملف صورة فعلاً (magic bytes)
        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->buffer($binary);

        if (!in_array($realMime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            Log::warning('POD base64: المحتوى ليس صورة', ['detected_mime' => $realMime]);
            return null;
        }

        // 5. اسم ملف فريد
        $filename     = Str::uuid() . '.' . $extension;
        $relativePath = 'delivery/proofs/' . $filename;

        // 6. خزّن على disk 'public'
        try {
            $saved = Storage::disk('public')->put($relativePath, $binary);

            if (!$saved) {
                Log::error('POD base64: Storage::put فشل');
                return null;
            }

            return $relativePath;

        } catch (\Throwable $e) {
            Log::error('POD base64: استثناء أثناء الحفظ', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * إنشاء hash السلامة للتوقيع.
     */
    protected function makeIntegrityHash(
        DeliveryTask $task,
        ProofType $type,
        float $lat,
        float $lng,
        ?string $extra = null
    ): string {
        return hash('sha256', implode('|', [
            $task->id,
            $type->value,
            $lat,
            $lng,
            $extra ?? '',
            config('app.key'),
        ]));
    }

    /**
     * حساب المسافة بين موقع POD وموقع التسليم.
     */
    protected function distanceToTask(float $lat, float $lng, DeliveryTask $task): float
    {
        $agent = new Coordinate($lat, $lng);
        $customer = new Coordinate(
            (float) $task->delivery_lat,
            (float) $task->delivery_lng,
        );

        return app(\App\Services\Maps\MapsManager::class)
            ->distance($agent, $customer)
            ->distanceMeters();
    }
}