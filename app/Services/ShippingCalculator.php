<?php

namespace App\Services;

use App\Models\Address;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\Branch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ShippingCalculator
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

    /**
     * حساب الشحن لجميع فرعي السلة.
     */
public function calculate(Collection $cartItems, Address $address): array
{
    // ✅ التحقق من الدولة
    $countryCheck = $this->validateCountry($address);
    if (!$countryCheck['allowed']) {
        return [
            '_error' => $countryCheck['message'],
        ];
    }

    $branchShipping = [];
    $branchGroups = $cartItems->groupBy('branch_id');

    foreach ($branchGroups as $branchId => $items) {
        $branch = Branch::with('shippingZones.methods.carrier', 'shippingSettings')->find($branchId);

        if (!$branch || !$branch->isActive()) {
            $branchShipping[$branchId] = [
                'available'   => false,
                'branch_name' => $branch->store->name ?? 'الفرع',
                'message'     => 'الفرع غير متاح للشحن حالياً',
                'methods'     => collect(),   // ✅ أضف هذا دائمًا
            ];
            continue;
        }

        $zone = $this->findMatchingZone($branch, $address);

        if (!$zone) {
            $branchShipping[$branchId] = [
                'available'   => false,
                'branch_name' => $branch->store->name ?? 'الفرع',
                'message'     => 'لا نشحن إلى هذه المنطقة حالياً',
                'methods'     => collect(),
            ];
            continue;
        }

        $totalWeight = $this->calculateTotalWeight($items, $branch);
        $totalPrice  = $items->sum('total_price');

        $methods = $this->getAvailableMethods($zone, $totalWeight, $totalPrice);

        if ($methods->isEmpty()) {
            $branchShipping[$branchId] = [
                'available'   => false,
                'branch_name' => $branch->store->name ?? 'الفرع',
                'message'     => 'لا توجد طرق شحن متاحة للوزن الحالي',
                'methods'     => collect(),
            ];
            continue;
        }

        $branchShipping[$branchId] = [
            'available'       => true,
            'branch_name'     => $branch->store->name ?? 'الفرع',
            'zone'            => $zone->name,
            'total_weight'    => $totalWeight,
            'methods'         => $methods,        // Collection
            'selected_method' => $methods->first(),
        ];
    }

    return $branchShipping;
}
    /**
     * ✅ التحقق من أن الدولة مسموح بالشحن إليها.
     */
    protected function validateCountry(Address $address): array
    {
        $platformCountry = $this->settingsService->get('shipping', 'platform_country', 'SA');
        $allowedCountries = $this->settingsService->get('shipping', 'allowed_countries', []);
        $internationalShipping = $this->settingsService->get('shipping', 'international_shipping', true);

        // إذا لم تكن الدولة محددة، نفترض أن الشحن مسموح
        if (!$address->country_code) {
            return ['allowed' => true];
        }

        // ✅ إذا كانت الدولة داخلية (نفس بلد المنصة) → مسموح دائماً
        if ($address->country_code === $platformCountry) {
            return ['allowed' => true];
        }

        // ✅ للدول الدولية → يجب تفعيل الشحن الدولي
        if (!$internationalShipping) {
            return [
                'allowed' => false,
                'message' => 'الشحن الدولي غير متاح حالياً. نشحن فقط داخل ' . $platformCountry,
            ];
        }

        // ✅ التحقق من قائمة الدول المسموح بها
        if (!empty($allowedCountries) && !in_array($address->country_code, $allowedCountries)) {
            return [
                'allowed' => false,
                'message' => 'لا نشحن إلى هذه الدولة حالياً',
            ];
        }

        return ['allowed' => true];
    }

    /**
     * إيجاد منطقة الشحن المطابقة لعنوان العميل.
     */
    private function findMatchingZone(Branch $branch, Address $address): ?ShippingZone
    {
        Log::info('Matching zone', [
            'branch_id' => $branch->id,
            'address_city' => $address->city,
            'address_state' => $address->state_province,
            'address_country' => $address->country_code,
        ]);

        return $branch->shippingZones()
            ->where('is_active', true)
            ->orderBy('position')
            ->get()
            ->first(function ($zone) use ($address) {
                return $zone->matchesAddress($address);
            });
    }

    /**
     * ✅ حساب الوزن الإجمالي باستخدام الوزن الافتراضي من الإعدادات.
     */
    private function calculateTotalWeight(Collection $items, Branch $branch): float
    {
        // ✅ الوزن الافتراضي من الإعدادات
        $defaultWeight = $this->settingsService->get('shipping', 'default_weight_kg', 0.5);

        $total = 0;
        foreach ($items as $item) {
            $productWeight = $item->product->weight ?? $defaultWeight;
            $total += $productWeight * $item->quantity;
        }

        // إضافة وزن التغليف
        $packagingGrams = $branch->shippingSettings->packaging_weight_grams ?? 0;
        $total += $packagingGrams / 1000;

        return round($total, 2);
    }

    /**
     * ✅ الحصول على أبعاد الصندوق الافتراضية.
     */
    public function getDefaultBoxDimensions(): array
    {
        return [
            'length' => $this->settingsService->get('shipping', 'default_box_length_cm', 30),
            'width' => $this->settingsService->get('shipping', 'default_box_width_cm', 20),
            'height' => $this->settingsService->get('shipping', 'default_box_height_cm', 15),
        ];
    }

    /**
     * الحصول على طرق الشحن المتاحة مع التكلفة.
     */
    private function getAvailableMethods(ShippingZone $zone, float $weight, float $price): Collection
    {
        return $zone->methods()
            ->where('is_active', true)
            ->orderBy('position')
            ->get()
            ->filter(function ($method) use ($weight, $price) {
                if ($method->max_weight_kg && $weight > $method->max_weight_kg) {
                    return false;
                }
                if ($method->min_weight_kg && $weight < $method->min_weight_kg) {
                    return false;
                }
                if ($method->max_order_amount && $price > $method->max_order_amount) {
                    return false;
                }
                if ($method->min_order_amount && $price < $method->min_order_amount) {
                    return false;
                }
                return true;
            })
            ->map(function ($method) use ($weight, $price) {
                $cost = $method->calculateCost($weight, $price);

                return [
                    'id' => $method->id,
                    'name' => $method->name,
                    'code' => $method->code,
                    'carrier' => $method->carrier?->display_name ?? 'شحن يدوي',
                    'cost' => $cost,
                    'is_free' => $cost == 0,
                    'estimated_days_min' => $method->estimated_days_min,
                    'estimated_days_max' => $method->estimated_days_max,
                ];
            });
    }

    /**
     * ✅ الحصول على سياسة الشحن العامة.
     */
    public function getShippingPolicyText(): ?string
    {
        return $this->settingsService->get('shipping', 'shipping_policy_text', null);
    }

    /**
     * حساب تكلفة الشحن لمنتج واحد (استخدام في الطلبات).
     */
    public function calculateForOrder(Collection $orderItems, Address $address): array
    {
        return $this->calculate($orderItems, $address);
    }
}