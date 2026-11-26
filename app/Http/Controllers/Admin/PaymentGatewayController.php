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
  
    public function index(Request $request)
    {
        // 1. بناء الاستعلام (منع N+1 لا ينطبق هنا كثيراً لكن نستخدمه للفلترة)
        $query = PaymentGateway::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->search);
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('display_name', 'like', "%{$search}%");
            })
            ->when($request->filled('is_active'), fn($q) => $q->where('is_active', $request->is_active === '1'))
            ->when($request->filled('is_sandbox'), fn($q) => $q->where('is_sandbox', $request->is_sandbox === '1'));

        $gateways = (clone $query)->orderBy('position')->orderBy('id')->paginate(15)->withQueryString();

        // 2. الإحصائيات
        $statsRow = (clone $query)->reorder()->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN is_sandbox = 1 THEN 1 ELSE 0 END) as sandbox,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
        ")->first();

        $stats = [
            'total'    => (int) ($statsRow->total ?? 0),
            'active'   => (int) ($statsRow->active ?? 0),
            'sandbox'  => (int) ($statsRow->sandbox ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
        ];

        // 3. المخططات
        $statusChart = [
            ['name' => 'نشطة', 'value' => $stats['active'], 'itemStyle' => ['color' => '#10b981']],
            ['name' => 'معطلة', 'value' => $stats['inactive'], 'itemStyle' => ['color' => '#f43f5e']],
        ];

        $envChart = [
            ['name' => 'إنتاجي', 'value' => $stats['total'] - $stats['sandbox'], 'itemStyle' => ['color' => '#3b82f6']],
            ['name' => 'تجريبي', 'value' => $stats['sandbox'], 'itemStyle' => ['color' => '#f59e0b']],
        ];

        $chartData = ['status' => $statusChart, 'environment' => $envChart];

        // 4. استجابة AJAX
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'html'      => view('admin.payment-gateways._grid', compact('gateways'))->render(),
                'stats'     => $stats,
                'chartData' => $chartData,
            ]);
        }

        return view('admin.payment-gateways.index', compact('gateways', 'stats', 'chartData'));
    }

    // ... (احتفظ بدوال create, store, edit, update كما هي)

    // 5. تحديث دالة التفعيل لدعم AJAX
    public function toggle(Request $request, PaymentGateway $paymentGateway)
    {
        try {
            $newState = !$paymentGateway->is_active;

            if ($paymentGateway->code === 'cod' && !$newState) {
                if ($request->ajax()) return response()->json(['success' => false, 'message' => 'لا يمكن تعطيل بوابة الدفع عند الاستلام.'], 422);
                return back()->with('error', 'لا يمكن تعطيل بوابة الدفع عند الاستلام.');
            }

            $paymentGateway->update(['is_active' => $newState]);

            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => $newState ? 'تم تفعيل البوابة' : 'تم تعطيل البوابة']);
            }

            return back()->with('success', $newState ? 'تم تفعيل البوابة' : 'تم تعطيل البوابة');
        } catch (\Throwable $e) {
            if ($request->ajax()) return response()->json(['success' => false, 'message' => 'فشل تغيير الحالة'], 500);
            return back()->with('error', 'فشل تغيير الحالة');
        }
    }

    // 6. تحديث دالة الحذف لدعم AJAX
    public function destroy(Request $request, PaymentGateway $paymentGateway)
    {
        try {
            if ($paymentGateway->transactions()->exists()) {
                if ($request->ajax()) return response()->json(['success' => false, 'message' => 'لا يمكن حذف بوابة مرتبطة بمعاملات.'], 422);
                return back()->with('error', 'لا يمكن حذف بوابة مرتبطة بمعاملات.');
            }

            if (in_array($paymentGateway->code, self::KEYLESS_GATEWAYS, true)) {
                if ($request->ajax()) return response()->json(['success' => false, 'message' => 'لا يمكن حذف بوابة الدفع عند الاستلام.'], 422);
                return back()->with('error', 'لا يمكن حذف بوابة الدفع عند الاستلام.');
            }

            $activeCount = PaymentGateway::where('is_active', true)->whereNotIn('code', self::KEYLESS_GATEWAYS)->count();
            if ($paymentGateway->is_active && $activeCount <= 1) {
                if ($request->ajax()) return response()->json(['success' => false, 'message' => 'لا يمكن حذف البوابة النشطة الوحيدة.'], 422);
                return back()->with('error', 'لا يمكن حذف البوابة النشطة الوحيدة.');
            }

            $paymentGateway->delete();

            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'تم حذف البوابة بنجاح']);
            }

            return redirect()->route('admin.payment-gateways.index')->with('success', 'تم حذف البوابة');
        } catch (\Throwable $e) {
            if ($request->ajax()) return response()->json(['success' => false, 'message' => 'فشل الحذف'], 500);
            return back()->with('error', 'فشل الحذف');
        }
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


}
