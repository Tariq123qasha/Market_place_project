<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Address;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    /**
     * إنشاء سجل عميل جديد (يُستدعى من AuthService)
     */
    public function createCustomer($user): Customer
    {
        return Customer::create([
            'user_id' => $user->id,
            'status' => 'active',
            'preferred_language' => $user->preferred_language ?? 'ar',
            'preferred_currency' => $user->preferred_currency ?? 'SAR',
        ]);
    }

    /**
     * إضافة عنوان جديد للعميل
     */
  /**
 * إضافة عنوان جديد للعميل — مع دعم الإحداثيات
 */
public function addAddress(Customer $customer, array $data): Address
{
    return DB::transaction(function () use ($customer, $data) {
        // ✅ إذا كان العنوان الأول، اجعله افتراضياً
        $isFirst = $customer->addresses()->count() === 0;

        // ✅ التحقق من وجود الإحداثيات
        $latitude  = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $longitude = isset($data['longitude']) ? (float) $data['longitude'] : null;

        if (!$latitude || !$longitude) {
            throw new \DomainException('يجب تحديد موقعك على الخريطة قبل الحفظ');
        }

        $address = $customer->addresses()->create([
            'label'        => $data['label'] ?? null,
            'type'         => $data['type'] ?? 'home',
            'full_name'    => $data['full_name'],
            'phone'        => $data['phone'],
            'phone_alternate' => $data['phone_alternate'] ?? null,
            'country'      => $data['country'] ?? 'اليمن',
            'country_code' => $data['country_code'] ?? 'YE',
            'city'         => $data['city'],
            'state_province' => $data['state_province'] ?? null,
            'district'     => $data['district'] ?? null,
            'street'       => $data['street'] ?? null,
            'building_number' => $data['building_number'] ?? null,
            'apartment_number' => $data['apartment_number'] ?? null,
            'floor_number' => $data['floor_number'] ?? null,
            'postal_code'  => $data['postal_code'] ?? null,
            'additional_directions' => $data['additional_directions'] ?? null,

            // ✅ الإحداثيات
            'latitude'  => $latitude,
            'longitude' => $longitude,

            // ✅ الافتراضي
            'is_default_shipping' => $isFirst || ($data['is_default_shipping'] ?? false),
            'is_default_billing'  => $isFirst || ($data['is_default_billing'] ?? false),
            'is_active'           => true,
        ]);

        // إذا تم تعيينه كافتراضي، تحديث باقي العناوين
        if ($address->is_default_shipping) {
            $customer->addresses()
                ->where('id', '!=', $address->id)
                ->update(['is_default_shipping' => false]);
        }
        if ($address->is_default_billing) {
            $customer->addresses()
                ->where('id', '!=', $address->id)
                ->update(['is_default_billing' => false]);
        }

        return $address;
    });
}

/**
 * تحديث عنوان — مع دعم الإحداثيات
 */
public function updateAddress(Address $address, array $data): Address
{
    return DB::transaction(function () use ($address, $data) {
        // ✅ Cast الإحداثيات
        if (isset($data['latitude'])) {
            $data['latitude'] = (float) $data['latitude'];
        }
        if (isset($data['longitude'])) {
            $data['longitude'] = (float) $data['longitude'];
        }

        $address->update($data);

        // إذا تم تعيينه كافتراضي
        if ($address->is_default_shipping) {
            $address->customer->addresses()
                ->where('id', '!=', $address->id)
                ->update(['is_default_shipping' => false]);
        }
        if ($address->is_default_billing) {
            $address->customer->addresses()
                ->where('id', '!=', $address->id)
                ->update(['is_default_billing' => false]);
        }

        return $address;
    });
}
    /**
     * حذف عنوان
     */
    public function deleteAddress(Address $address): void
    {
        // إذا كان العنوان الافتراضي، عيّن عنواناً آخر كافتراضي
        if ($address->is_default_shipping) {
            $newDefault = $address->customer->addresses()
                ->where('id', '!=', $address->id)
                ->first();
            if ($newDefault) {
                $newDefault->update(['is_default_shipping' => true]);
            }
        }
        if ($address->is_default_billing) {
            $newDefault = $address->customer->addresses()
                ->where('id', '!=', $address->id)
                ->first();
            if ($newDefault) {
                $newDefault->update(['is_default_billing' => true]);
            }
        }

        $address->delete();
    }

    /**
     * تعيين عنوان كافتراضي للشحن
     */
    public function setDefaultShipping(Customer $customer, Address $address): void
    {
        $customer->addresses()->update(['is_default_shipping' => false]);
        $address->update(['is_default_shipping' => true]);
    }

    /**
     * تعيين عنوان كافتراضي للفوترة
     */
    public function setDefaultBilling(Customer $customer, Address $address): void
    {
        $customer->addresses()->update(['is_default_billing' => false]);
        $address->update(['is_default_billing' => true]);
    }
}