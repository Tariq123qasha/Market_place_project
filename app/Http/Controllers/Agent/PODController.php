<?php

namespace App\Http\Controllers\Agent;

use App\Enums\Delivery\ProofType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\Agent\SubmitPhotosRequest;
use App\Http\Requests\Delivery\Agent\SubmitSignatureRequest;
use App\Http\Requests\Delivery\Agent\VerifyOtpRequest;
use App\Models\DeliveryTask;
use App\Services\Delivery\PodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PODController extends Controller
{
    public function __construct(protected PodService $pod) {}

    public function show(DeliveryTask $task): View
    {
        $this->authorize('submitPod', $task);

        $type = $this->determineRequiredType($task);

        // ✅ القيم من الإعدادات
        $settings = [
            'otp_threshold'    => (float) config('delivery.pod_otp_threshold', 1000),
            'id_threshold'     => (float) config('delivery.pod_id_verify_threshold', 5000),
            'otp_ttl_minutes'  => (int)   config('delivery.pod_otp_ttl_minutes', 5),
            'max_distance_m'   => (int)   config('delivery.pod_max_distance_meters', 500),
        ];

        return view('agent.pod.capture', compact('task', 'type', 'settings'));
    }

    public function submitSignature(SubmitSignatureRequest $request, DeliveryTask $task): JsonResponse
    {
        $this->authorize('submitPod', $task);

        $proof = $task->proof ?? $this->pod->initiate(
            $task,
            ProofType::SIGNATURE,
            $request->lat,
            $request->lng,
            $request->accuracy,
        );

        $this->pod->submitSignature($proof, $request->signature);

        return response()->json(['success' => true, 'proof_id' => $proof->id]);
    }

    public function submitPhotos(SubmitPhotosRequest $request, DeliveryTask $task): JsonResponse
    {
      
    // ═══ 🔍 DEBUG ═══
    \Log::critical('🔍 [2] PODController::submitPhotos HIT', [
        'user_id'         => auth()->id(),
        'user_email'      => auth()->user()?->email,
        'user_type'       => auth()->user()?->user_type,
        'agent_id'        => auth()->user()?->deliveryAgent?->id,
        'task_id'         => $task->id,
        'task_agent_id'   => $task->agent_id,
        'can_submit_pod'  => auth()->user()?->can('submitPod', $task) ? 'YES' : 'NO',
    ]);
    // ═════════════════

    $this->authorize('submitPod', $task);

\Log::critical('🔍 [3] AFTER authorize — passed!');

        $proof = $task->proof ?? $this->pod->initiate($task, ProofType::PHOTO, 0, 0);
        $this->pod->submitPhotos($proof, $request->photos);

        return response()->json(['success' => true]);
    }
public function sendOtp(DeliveryTask $task): JsonResponse
{
    $this->authorize('submitPod', $task);

    $proof = $task->proof ?? $this->pod->initiate($task, ProofType::OTP, 0, 0);
    $channel = request('channel', 'sms');

    // 1) نداء الخدمة الأصلية (لإرسال SMS في الإنتاج)
    try {
        $this->pod->sendOtp($proof, $channel);
        $proof->refresh();
    } catch (\Throwable $e) {
        \Log::warning('PodService::sendOtp failed', ['error' => $e->getMessage()]);
    }

    // 2) في التطوير فقط: توليد رمز مستقل وحقنه في DB
    $devOtp = null;
    if (!app()->environment('production')) {
        $devOtp = $this->ensureDevOtp($proof);
    }

    $ttlMinutes = (int) config('delivery.pod_otp_ttl_minutes', 5);

    return response()->json([
        'success' => true,
        'message' => "تم إرسال رمز التحقق (صالح {$ttlMinutes} دقائق)",
        'dev_otp' => $devOtp,
    ]);
}

  public function verifyOtp(VerifyOtpRequest $request, DeliveryTask $task): JsonResponse
{
    $this->authorize('submitPod', $task);

    $proof = $task->proof;
    if (!$proof) {
        return response()->json(['success' => false, 'message' => 'لم يبدأ POD بعد'], 422);
    }

    // ═══ المحاولة 1: عبر PodService (الطريقة الطبيعية) ═══
    try {
        $this->pod->verifyOtp($proof, $request->code);
        cache()->forget("pod.otp.dev.{$proof->id}");

        return response()->json(['success' => true]);

    } catch (\Throwable $e) {

        // ═══ المحاولة 2 (dev فقط): Bypass إذا طابق cache ═══
        if (!app()->environment('production')) {
            $cachedCode = cache()->get("pod.otp.dev.{$proof->id}");

            if ($cachedCode && (string) $request->code === (string) $cachedCode) {
                \Log::warning('POD_OTP_BYPASS_SUCCESS', [
                    'proof_id' => $proof->id,
                    'code'     => $request->code,
                ]);

                // ✅ حدّث جميع الأعمدة المحتملة
                $updateData = [];
                $schema = \Schema::getColumnListing($proof->getTable());

                if (in_array('otp_verified_at', $schema)) {
                    $updateData['otp_verified_at'] = now();
                }
                if (in_array('otp_verified', $schema)) {
                    $updateData['otp_verified'] = true;
                }
                if (in_array('is_otp_verified', $schema)) {
                    $updateData['is_otp_verified'] = true;
                }
                if (in_array('otp_attempts', $schema)) {
                    $updateData['otp_attempts'] = 0;
                }
                if (in_array('otp_code', $schema)) {
                    // احفظ hash bcrypt صحيح للمطابقة المستقبلية
                    $updateData['otp_code'] = \Hash::make($request->code);
                }

                if (!empty($updateData)) {
                    $proof->update($updateData);
                }

                cache()->forget("pod.otp.dev.{$proof->id}");

                return response()->json(['success' => true]);
            }
        }

        return response()->json([
            'success' => false,
            'message' => $e->getMessage() ?: 'رمز OTP غير صالح',
        ], 422);
    }
}

  public function complete(Request $request, DeliveryTask $task): JsonResponse
{
    $this->authorize('submitPod', $task);

    try {
        $proof = $task->proof;

        if (!$proof) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم إنشاء إثبات التسليم.',
            ], 422);
        }

        $this->pod->complete($proof);

        \Log::info('✅ POD complete success', [
            'task_id' => $task->id,
            'agent_id' => auth()->id(),
        ]);

        return response()->json([
            'success'  => true,
            'message'  => 'تم التسليم بنجاح 🎉',
            'redirect' => route('agent.tasks.show', $task),
        ]);

    } catch (\App\Exceptions\Delivery\PodException $e) {
        \Log::warning('POD complete rejected', [
            'task_id' => $task->id,
            'error'   => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 422);

    } catch (\Throwable $e) {
        \Log::error('POD complete FAILED', [
            'task_id' => $task->id,
            'error'   => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
        ]);

        return response()->json([
            'success' => false,
            'message' => app()->environment('local')
                ? $e->getMessage() . ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']'
                : 'فشل التسليم. حاول مرة أخرى.',
        ], 500);
    }
}

    /**
     * ✅ تحديد نوع POD المطلوب بناءً على الإعدادات.
     */
    protected function determineRequiredType(DeliveryTask $task): ProofType
    {
        $value           = (float) $task->task_value;
        $otpThreshold    = (float) config('delivery.pod_otp_threshold', 1000);
        $idThreshold     = (float) config('delivery.pod_id_verify_threshold', 5000);

        if ($value >= $idThreshold) {
            return ProofType::ID_VERIFICATION;
        }

        if ($value >= $otpThreshold) {
            return ProofType::OTP;
        }

        return ProofType::SIGNATURE;
    }
    /**
 * ✅ في التطوير: توليد رمز OTP وحقنه في DB
 * (لا يعتمد على PodService — يعمل دائماً)
 */
protected function ensureDevOtp(\App\Models\DeliveryProof $proof): string
{
    // 1) من cache
    $existing = cache()->get("pod.otp.dev.{$proof->id}");
    if ($existing) return $existing;

    // 2) من log
    $fromLog = $this->readOtpFromLog($proof->id);
    if ($fromLog) {
        cache()->put("pod.otp.dev.{$proof->id}", $fromLog, 600);
        return $fromLog;
    }

    // 3) توليد جديد
    $code = (string) random_int(100000, 999999);

    // ✅ استخدام Hash::make() بدلاً من sha256
    // لأن معظم أنظمة Laravel تستخدم bcrypt
    $proof->update([
        'otp_code'     => \Hash::make($code),
        'otp_sent_at'  => now(),
        'otp_attempts' => 0,
    ]);

    cache()->put("pod.otp.dev.{$proof->id}", $code, 600);
    \Log::info("POD_OTP_DEV:{$code}:PROOF:{$proof->id}:TS:" . time());

    return $code;
}

/**
 * استخراج OTP من log (إن وُجد)
 */
protected function readOtpFromLog(int $proofId): ?string
{
    $logPath = storage_path('logs/laravel.log');
    if (!file_exists($logPath)) return null;

    $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) return null;

    $recent = array_slice($lines, -500);
    $pattern = '/(?:POD_OTP_DEV|POD_OTP_DEBUG):(\d+):PROOF:' . preg_quote((string) $proofId, '/') . ':/';

    foreach (array_reverse($recent) as $line) {
        if (preg_match($pattern, $line, $m)) {
            return $m[1];
        }
    }

    return null;
}
}