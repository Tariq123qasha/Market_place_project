<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\ShippingCarrier;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\BranchShippingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingController extends Controller
{
    /**
     * عرض إعدادات الشحن العامة للفرع.
     */
    public function settings(): View
    {
        $branch = auth()->user()->branch;
        $settings = $branch->shippingSettings ?? BranchShippingSettings::create(['branch_id' => $branch->id]);

        return view('branch.shipping.settings', compact('settings'));
    }

    /**
     * تحديث الإعدادات العامة للشحن.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $branch = auth()->user()->branch;
        $settings = $branch->shippingSettings ?? new BranchShippingSettings(['branch_id' => $branch->id]);
$request->merge([
    'cut_off_time' => $this->normalizeTime($request->input('cut_off_time')),
]);

$validated = $request->validate([
    'cut_off_time' => ['nullable', 'date_format:H:i'],
    // ...
]);
        $validated = $request->validate([
            'handling_days_min' => ['required', 'integer', 'min:0', 'max:30'],
            'handling_days_max' => ['required', 'integer', 'min:0', 'max:30', 'gte:handling_days_min'],
            'cut_off_time' => ['nullable', 'date_format:H:i'],
            'packaging_weight_grams' => ['required', 'integer', 'min:0'],
            'default_box_length_cm' => ['nullable', 'numeric', 'min:0'],
            'default_box_width_cm' => ['nullable', 'numeric', 'min:0'],
            'default_box_height_cm' => ['nullable', 'numeric', 'min:0'],
            'international_shipping_enabled' => ['boolean'],
            'international_countries' => ['nullable', 'string'],
            'cod_enabled' => ['boolean'],
            'cod_fee' => ['nullable', 'numeric', 'min:0'],
            'shipping_policy' => ['nullable', 'string'],
        ]);

        // تحويل الدول من نص إلى مصفوفة
        if (!empty($validated['international_countries'])) {
            $validated['international_countries'] = array_map('trim', explode(',', $validated['international_countries']));
        } else {
            $validated['international_countries'] = null;
        }

        $settings->update($validated);

        return back()->with('success', 'تم تحديث إعدادات الشحن');
    }
private function normalizeTime(?string $value): ?string
{
    if ($value === null || trim($value) === '') return null;

    $s     = trim($value);
    $isPM  = (bool) preg_match('/م|PM|pm|مساء/u', $s);
    $isAM  = (bool) preg_match('/ص|AM|am|صباح/u', $s);

    if (preg_match('/(\d{1,2}):(\d{2})/', $s, $m)) {
        $h = (int) $m[1];
        if ($isPM && $h < 12)  $h += 12;
        if ($isAM && $h === 12) $h = 0;
        return sprintf('%02d:%s', $h, $m[2]);
    }
    return $value;
}
    /**
     * عرض مناطق الشحن.
     */
    public function zones(): View
    {
        $branch = auth()->user()->branch;
        $zones = $branch->shippingZones()->withCount('methods')->paginate(15);

        return view('branch.shipping.zones.index', compact('zones'));
    }

    /**
     * عرض صفحة إنشاء منطقة شحن.
     */
    public function createZone(): View
    {
        return view('branch.shipping.zones.create');
    }

    /**
     * حفظ منطقة شحن جديدة.
     */
    public function storeZone(Request $request): RedirectResponse
    {
        $branch = auth()->user()->branch;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'countries' => ['required', 'array'],
            'cities' => ['nullable', 'array'],
            'regions' => ['nullable', 'array'],
            'postal_codes' => ['nullable', 'array'],
        ]);

        // معالجة القيم النصية المفصولة بفواصل
        $validated['countries'] = $this->splitArrayValues($validated['countries'] ?? []);
        $validated['cities'] = $this->splitArrayValues($validated['cities'] ?? []);
        $validated['regions'] = $this->splitArrayValues($validated['regions'] ?? []);
        $validated['postal_codes'] = $this->splitArrayValues($validated['postal_codes'] ?? []);

        $zone = $branch->shippingZones()->create($validated);

        return redirect()->route('branch.shipping.zones.edit', $zone)
            ->with('success', 'تم إنشاء المنطقة. الآن أضف طرق الشحن.');
    }

    /**
     * عرض صفحة تعديل منطقة (مع طرقها).
     */
    public function editZone(ShippingZone $zone): View
    {
        $this->authorizeZone($zone);
        $zone->load('methods.carrier');
        $carriers = ShippingCarrier::active()->get();

        return view('branch.shipping.zones.edit', compact('zone', 'carriers'));
    }

    /**
     * تحديث منطقة شحن.
     */
    public function updateZone(Request $request, ShippingZone $zone): RedirectResponse
    {
        $this->authorizeZone($zone);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'countries' => ['required', 'array'],
            'cities' => ['nullable', 'array'],
            'regions' => ['nullable', 'array'],
            'postal_codes' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        // معالجة القيم النصية المفصولة بفواصل
        $validated['countries'] = $this->splitArrayValues($validated['countries'] ?? []);
        $validated['cities'] = $this->splitArrayValues($validated['cities'] ?? []);
        $validated['regions'] = $this->splitArrayValues($validated['regions'] ?? []);
        $validated['postal_codes'] = $this->splitArrayValues($validated['postal_codes'] ?? []);

        $zone->update($validated);

        return back()->with('success', 'تم تحديث المنطقة');
    }

    /**
     * حذف منطقة.
     */
    public function destroyZone(ShippingZone $zone): RedirectResponse
    {
        $this->authorizeZone($zone);
        $zone->delete();

        return redirect()->route('branch.shipping.zones.index')
            ->with('success', 'تم حذف المنطقة');
    }

    /**
     * إضافة طريقة شحن لمنطقة.
     */
    public function storeMethod(Request $request, ShippingZone $zone): RedirectResponse
    {
        $this->authorizeZone($zone);

        $validated = $this->validateMethod($request);

        $zone->methods()->create($validated);

        return back()->with('success', 'تم إضافة طريقة الشحن');
    }

    /**
     * تحديث طريقة شحن.
     */
    public function updateMethod(Request $request, ShippingMethod $method): RedirectResponse
    {
        $this->authorizeMethod($method);

        $validated = $this->validateMethod($request);

        $method->update($validated);

        return back()->with('success', 'تم تحديث طريقة الشحن');
    }

    /**
     * حذف طريقة شحن.
     */
    public function destroyMethod(ShippingMethod $method): RedirectResponse
    {
        $this->authorizeMethod($method);
        $method->delete();

        return back()->with('success', 'تم حذف طريقة الشحن');
    }

    /**
     * التحقق من بيانات طريقة الشحن.
     */
    private function validateMethod(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50'],
            'carrier_id' => ['nullable', 'exists:shipping_carriers,id'],
            'pricing_type' => ['required', 'in:flat_rate,weight_based,price_based'],
            'base_cost' => ['required', 'numeric', 'min:0'],
            'cost_per_kg' => ['nullable', 'numeric', 'min:0'],
            'cost_percentage' => ['nullable', 'numeric', 'min:0'],
            'max_cost' => ['nullable', 'numeric', 'min:0'],
            'free_shipping_enabled' => ['boolean'],
            'free_shipping_min_amount' => ['nullable', 'numeric', 'min:0'],
            'free_shipping_min_weight' => ['nullable', 'numeric', 'min:0'],
            'estimated_days_min' => ['required', 'integer', 'min:0'],
            'estimated_days_max' => ['required', 'integer', 'min:0', 'gte:estimated_days_min'],
            'max_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_order_amount' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    /**
     * تقسيم القيم النصية المفصولة بفواصل إلى عناصر منفصلة.
     */
    private function splitArrayValues(array $values): array
    {
        $result = [];
        foreach ($values as $value) {
            if (is_string($value) && str_contains($value, ',')) {
                $parts = array_map('trim', explode(',', $value));
                $result = array_merge($result, $parts);
            } else {
                $result[] = $value;
            }
        }
        return array_filter($result);
    }

    private function authorizeZone(ShippingZone $zone): void
    {
        if ($zone->branch_id !== auth()->user()->branch->id) {
            abort(403);
        }
    }

    private function authorizeMethod(ShippingMethod $method): void
    {
        if ($method->zone->branch_id !== auth()->user()->branch->id) {
            abort(403);
        }
    }
}