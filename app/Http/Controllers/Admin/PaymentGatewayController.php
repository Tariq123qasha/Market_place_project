<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentGatewayController extends Controller
{
    /**
     * البوابات المدعومة رسمياً في النظام
     */
    protected const SUPPORTED_CODES = [
        'moyasar',
        'hyperpay',
        'tap',
        'paytabs',
        'cod',
    ];

    /**
     * البوابات التي لا تحتاج مفاتيح API
     */
    protected const KEYLESS_GATEWAYS = [
        'cod',
    ];

    // =====================================================================
    // 1) INDEX
    // =====================================================================
    public function index(): View
    {
        $gateways = PaymentGateway::orderBy('position')
            ->orderBy('id')
            ->paginate(20);

        return view('admin.payment-gateways.index', compact('gateways'));
    }

    // =====================================================================
    // 2) CREATE
    // =====================================================================
    public function create(): View
    {
        return view('admin.payment-gateways.create', [
            'supportedCodes' => self::SUPPORTED_CODES,
        ]);
    }

    // =====================================================================
    // 3) STORE
    // =====================================================================
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'code'           => [
                'required',
                'string',
                'max:50',
                'unique:payment_gateways,code',
                Rule::in(self::SUPPORTED_CODES),
            ],
            'display_name'   => ['required', 'string', 'max:150'],
            'description'    => ['nullable', 'string', 'max:500'],
            'api_key'        => ['nullable', 'string', 'max:1000'],
            'api_secret'     => ['nullable', 'string', 'max:1000'],
            'webhook_secret' => ['nullable', 'string', 'max:1000'],
            'is_active'      => ['nullable', 'boolean'],
            'is_sandbox'     => ['nullable', 'boolean'],
            'percentage_fee' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fixed_fee'      => ['nullable', 'numeric', 'min:0'],
            'position'       => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'code.in'            => 'البوابة المختارة غير مدعومة في النظام.',
            'code.unique'        => 'هذه البوابة مضافة مسبقاً.',
            'percentage_fee.max' => 'الرسوم النسبية لا يمكن أن تتجاوز 100%.',
        ]);

        try {
            // ═══════════════════════════════════════════════════════════
            // ✅ فحص: هل البوابة من النوع الذي لا يحتاج مفاتيح؟
            // ═══════════════════════════════════════════════════════════
            $isKeyless = in_array(strtolower($validated['code']), self::KEYLESS_GATEWAYS, true);

            PaymentGateway::create([
                'name'           => $validated['name'],
                'code'           => strtolower($validated['code']),
                'display_name'   => $validated['display_name'],
                'description'    => $validated['description'] ?? null,

                // ✅ البوابات التي لا تحتاج مفاتيح → لا نحفظها
                'api_key'        => !$isKeyless && !empty($validated['api_key'])
                    ? Crypt::encryptString($validated['api_key'])
                    : null,
                'api_secret'     => !$isKeyless && !empty($validated['api_secret'])
                    ? Crypt::encryptString($validated['api_secret'])
                    : null,
                'webhook_secret' => !$isKeyless && !empty($validated['webhook_secret'])
                    ? Crypt::encryptString($validated['webhook_secret'])
                    : null,

                'is_active'      => $request->boolean('is_active', true),

                // ✅ COD → is_sandbox = false دائماً
                'is_sandbox'     => $isKeyless
                    ? false
                    : $request->boolean('is_sandbox', true),

                'percentage_fee' => $validated['percentage_fee'] ?? 0,
                'fixed_fee'      => $validated['fixed_fee'] ?? 0,
                'position'       => $validated['position'] ?? 0,
            ]);

            Log::info('Payment gateway created', [
                'code'           => $validated['code'],
                'is_keyless'     => $isKeyless,
                'is_sandbox'     => $isKeyless ? false : $request->boolean('is_sandbox', true),
                'admin'          => auth()->id(),
            ]);

            return redirect()
                ->route('admin.payment-gateways.index')
                ->with('success', 'تم إنشاء بوابة الدفع بنجاح');

        } catch (\Throwable $e) {
            Log::error('Failed to create payment gateway', [
                'error' => $e->getMessage(),
                'input' => $request->except(['api_key', 'api_secret', 'webhook_secret']),
            ]);

            return back()
                ->withInput()
                ->with('error', 'فشل إنشاء البوابة: ' . $e->getMessage());
        }
    }

    // =====================================================================
    // 4) EDIT
    // =====================================================================
    public function edit(PaymentGateway $paymentGateway): View
    {
        return view('admin.payment-gateways.edit', [
            'paymentGateway' => $paymentGateway,
            'supportedCodes' => self::SUPPORTED_CODES,
        ]);
    }

    // =====================================================================
    // 5) UPDATE
    // =====================================================================
    public function update(Request $request, PaymentGateway $paymentGateway): RedirectResponse
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:100'],
            'display_name'   => ['required', 'string', 'max:150'],
            'description'    => ['nullable', 'string', 'max:500'],
            'api_key'        => ['nullable', 'string', 'max:1000'],
            'api_secret'     => ['nullable', 'string', 'max:1000'],
            'webhook_secret' => ['nullable', 'string', 'max:1000'],
            'is_active'      => ['nullable', 'boolean'],
            'is_sandbox'     => ['nullable', 'boolean'],
            'percentage_fee' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fixed_fee'      => ['nullable', 'numeric', 'min:0'],
            'position'       => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'percentage_fee.max' => 'الرسوم النسبية لا يمكن أن تتجاوز 100%.',
        ]);

        try {
            // ═══════════════════════════════════════════════════════════
            // ✅ فحص: هل البوابة من النوع الذي لا يحتاج مفاتيح؟
            // ═══════════════════════════════════════════════════════════
            $isKeyless = in_array($paymentGateway->code, self::KEYLESS_GATEWAYS, true);

            // ═══════════════════════════════════════════════════════════
            // ✅ بناء البيانات المراد تحديثها
            // ═══════════════════════════════════════════════════════════
            $data = [
                'name'           => $validated['name'],
                'display_name'   => $validated['display_name'],
                'description'    => $validated['description'] ?? null,
                'is_active'      => $request->boolean('is_active', false),

                // ✅ COD → is_sandbox = false دائماً
                'is_sandbox'     => $isKeyless
                    ? false
                    : $request->boolean('is_sandbox', true),

                'percentage_fee' => $validated['percentage_fee'] ?? 0,
                'fixed_fee'      => $validated['fixed_fee'] ?? 0,
                'position'       => $validated['position'] ?? 0,
            ];

            // ═══════════════════════════════════════════════════════════
            // ✅ تحديث المفاتيح
            // ═══════════════════════════════════════════════════════════
            if (!$isKeyless) {
                // بوابات عادية → حدّث المفاتيح إن أُدخلت
                if ($request->filled('api_key')) {
                    $data['api_key'] = Crypt::encryptString($validated['api_key']);
                }
                if ($request->filled('api_secret')) {
                    $data['api_secret'] = Crypt::encryptString($validated['api_secret']);
                }
                if ($request->filled('webhook_secret')) {
                    $data['webhook_secret'] = Crypt::encryptString($validated['webhook_secret']);
                }
            } else {
                // ✅ COD → امسح أي مفاتيح موجودة (حماية)
                if ($paymentGateway->api_key
                    || $paymentGateway->api_secret
                    || $paymentGateway->webhook_secret) {

                    $data['api_key'] = null;
                    $data['api_secret'] = null;
                    $data['webhook_secret'] = null;

                    Log::warning('Cleared API keys from keyless gateway', [
                        'gateway_id' => $paymentGateway->id,
                        'code'       => $paymentGateway->code,
                        'admin'      => auth()->id(),
                    ]);
                }
            }

            // ═══════════════════════════════════════════════════════════
            // ✅ تسجيل التغييرات (بدون كشف المفاتيح)
            // ═══════════════════════════════════════════════════════════
            $changes = [];
            foreach ($data as $key => $value) {
                if (in_array($key, ['api_key', 'api_secret', 'webhook_secret'])) {
                    if ($paymentGateway->$key !== $value) {
                        $changes[] = "{$key} (changed)";
                    }
                    continue;
                }

                if ($paymentGateway->$key != $value) {
                    $changes[] = $key;
                }
            }

            $paymentGateway->update($data);

            Log::info('Payment gateway updated', [
                'gateway_id' => $paymentGateway->id,
                'code'       => $paymentGateway->code,
                'is_keyless' => $isKeyless,
                'changes'    => $changes,
                'admin'      => auth()->id(),
            ]);

            return redirect()
                ->route('admin.payment-gateways.index')
                ->with('success', 'تم تحديث بوابة الدفع بنجاح');

        } catch (\Throwable $e) {
            Log::error('Failed to update payment gateway', [
                'gateway_id' => $paymentGateway->id,
                'error'      => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'فشل تحديث البوابة: ' . $e->getMessage());
        }
    }

    // =====================================================================
    // 6) TOGGLE
    // =====================================================================
    public function toggle(PaymentGateway $paymentGateway): RedirectResponse
    {
        try {
            $newState = !$paymentGateway->is_active;

            // ✅ COD → لا يمكن تعطيلها (أساسية للدفع عند الاستلام)
            if ($paymentGateway->code === 'cod' && !$newState) {
                return back()->with('error', 'لا يمكن تعطيل بوابة الدفع عند الاستلام.');
            }

            $paymentGateway->update(['is_active' => $newState]);

            Log::info('Payment gateway toggled', [
                'gateway_id' => $paymentGateway->id,
                'code'       => $paymentGateway->code,
                'is_active'  => $newState,
                'admin'      => auth()->id(),
            ]);

            $status = $newState
                ? 'تم تفعيل البوابة ✅'
                : 'تم تعطيل البوابة ⏸️';

            return back()->with('success', $status);

        } catch (\Throwable $e) {
            Log::error('Failed to toggle gateway', [
                'gateway_id' => $paymentGateway->id,
                'error'      => $e->getMessage(),
            ]);

            return back()->with('error', 'فشل تغيير حالة البوابة');
        }
    }

    // =====================================================================
    // 7) DESTROY
    // =====================================================================
    public function destroy(PaymentGateway $paymentGateway): RedirectResponse
    {
        try {
            // ✅ حماية 1: منع حذف بوابة مرتبطة بمعاملات
            if ($paymentGateway->transactions()->exists()) {
                Log::warning('Attempted to delete gateway with transactions', [
                    'gateway_id' => $paymentGateway->id,
                    'code'       => $paymentGateway->code,
                    'admin'      => auth()->id(),
                ]);

                return back()->with('error', 'لا يمكن حذف بوابة مرتبطة بمعاملات. قم بتعطيلها بدلاً من ذلك.');
            }

            // ✅ حماية 2: منع حذف بوابة COD
            if (in_array($paymentGateway->code, self::KEYLESS_GATEWAYS, true)) {
                return back()->with('error', 'لا يمكن حذف بوابة الدفع عند الاستلام (أساسية في النظام).');
            }

            // ✅ حماية 3: منع حذف البوابة النشطة الوحيدة
            $activeCount = PaymentGateway::where('is_active', true)
                ->whereNotIn('code', self::KEYLESS_GATEWAYS)
                ->count();

            if ($paymentGateway->is_active && $activeCount <= 1) {
                return back()->with('error', 'لا يمكن حذف البوابة النشطة الوحيدة. فعّل بوابة أخرى أولاً.');
            }

            $code = $paymentGateway->code;

            $paymentGateway->delete();

            Log::warning('Payment gateway deleted', [
                'code'  => $code,
                'admin' => auth()->id(),
            ]);

            return redirect()
                ->route('admin.payment-gateways.index')
                ->with('success', "تم حذف بوابة {$code} بنجاح");

        } catch (\Throwable $e) {
            Log::error('Failed to delete gateway', [
                'gateway_id' => $paymentGateway->id,
                'error'      => $e->getMessage(),
            ]);

            return back()->with('error', 'فشل حذف البوابة');
        }
    }
}