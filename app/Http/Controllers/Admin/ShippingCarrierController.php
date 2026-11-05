<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingCarrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ShippingCarrierController extends Controller
{
    /**
     * عرض جميع شركات الشحن.
     */
    public function index(): View
    {
        $carriers = ShippingCarrier::orderBy('position')->paginate(20);
        return view('admin.shipping.carriers.index', compact('carriers'));
    }

    /**
     * عرض نموذج إضافة شركة شحن.
     */
    public function create(): View
    {
        return view('admin.shipping.carriers.create');
    }

    /**
     * حفظ شركة شحن جديدة.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCarrier($request);

        // التعامل مع الشعار
        if ($request->hasFile('logo')) {
            $validated['logo_url'] = $request->file('logo')->store('shipping-carriers', 'public');
        }

        // تشفير البيانات الحساسة
        $this->encryptApiData($request, $validated);

        // تعيين is_default
        if ($request->boolean('is_default')) {
            ShippingCarrier::query()->update(['is_default' => false]); // إلغاء الافتراضي السابق
            $validated['is_default'] = true;
        } else {
            $validated['is_default'] = false;
        }

        ShippingCarrier::create($validated);

        return redirect()
            ->route('admin.shipping.carriers.index')
            ->with('success', 'تم إنشاء شركة الشحن بنجاح');
    }

    /**
     * عرض نموذج تعديل شركة شحن.
     */
    public function edit(ShippingCarrier $carrier): View
    {
        return view('admin.shipping.carriers.edit', compact('carrier'));
    }

    /**
     * تحديث بيانات شركة شحن.
     */
    public function update(Request $request, ShippingCarrier $carrier): RedirectResponse
    {
        $validated = $this->validateCarrier($request, $carrier->id);

        // التعامل مع الشعار الجديد
        if ($request->hasFile('logo')) {
            // حذف الشعار القديم إن وجد
            if ($carrier->logo_url && Storage::disk('public')->exists($carrier->logo_url)) {
                Storage::disk('public')->delete($carrier->logo_url);
            }
            $validated['logo_url'] = $request->file('logo')->store('shipping-carriers', 'public');
        }

        // تشفير البيانات الحساسة
        $this->encryptApiData($request, $validated);

        // تعيين is_default
        if ($request->boolean('is_default')) {
            ShippingCarrier::where('id', '!=', $carrier->id)->update(['is_default' => false]);
            $validated['is_default'] = true;
        } else {
            $validated['is_default'] = false;
        }

        $carrier->update($validated);

        return redirect()
            ->route('admin.shipping.carriers.index')
            ->with('success', 'تم تحديث شركة الشحن بنجاح');
    }

    /**
     * تفعيل / تعطيل شركة شحن.
     */
    public function toggle(ShippingCarrier $carrier): RedirectResponse
    {
        $carrier->update(['is_active' => !$carrier->is_active]);
        return back()->with('success', 'تم تغيير حالة الشركة');
    }

    /**
     * حذف شركة شحن.
     */
    public function destroy(ShippingCarrier $carrier): RedirectResponse
    {
        // منع حذف الشركة الافتراضية
        if ($carrier->is_default) {
            return back()->with('error', 'لا يمكن حذف شركة الشحن الافتراضية');
        }

        if ($carrier->shipments()->exists()) {
            return back()->with('error', 'لا يمكن حذف شركة مرتبطة بشحنات');
        }

        // حذف الشعار
        if ($carrier->logo_url && Storage::disk('public')->exists($carrier->logo_url)) {
            Storage::disk('public')->delete($carrier->logo_url);
        }

        $carrier->delete();

        return redirect()
            ->route('admin.shipping.carriers.index')
            ->with('success', 'تم حذف الشركة بنجاح');
    }

    /**
     * التحقق من صحة البيانات.
     */
    private function validateCarrier(Request $request, ?int $carrierId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', 'unique:shipping_carriers,code,' . $carrierId],
            'display_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'website' => ['nullable', 'url'],
            'tracking_url_template' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'max:2048'], // 2MB
            'api_key' => ['nullable', 'string'],
            'api_secret' => ['nullable', 'string'],
            'api_endpoint' => ['nullable', 'url'],
            'api_sandbox_endpoint' => ['nullable', 'url'],
            'is_sandbox' => ['boolean'],
            'supports_tracking' => ['boolean'],
            'supports_label_generation' => ['boolean'],
            'supports_pickup' => ['boolean'],
            'supports_international' => ['boolean'],
            'max_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'max_dimensions_cm' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ]);
    }

    /**
     * تشفير بيانات API قبل الحفظ.
     */
    private function encryptApiData(Request $request, array &$validated): void
    {
        if ($request->filled('api_key')) {
            $validated['api_key'] = Crypt::encryptString($request->api_key);
        }
        if ($request->filled('api_secret')) {
            $validated['api_secret'] = Crypt::encryptString($request->api_secret);
        }
    }
}