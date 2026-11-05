<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\AddressRequest;
use App\Models\Address;
use App\Services\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class AddressController extends Controller
{
    public function __construct(
        protected CustomerService $customerService
    ) {}

    /**
     * عرض جميع عناوين العميل
     */
    public function index(): View
    {
        $customer  = auth()->user()->customer;
        $addresses = $customer->addresses()->latest()->get();

        return view('customer.addresses.index', compact('addresses'));
    }

    /**
     * عرض صفحة إضافة عنوان جديد
     */
    public function create(): View
    {
        // ✅ تمرير الإحداثيات الافتراضية للمستخدم
        $defaultLat = config('maps.default_center.lat', 15.3694);  // صنعاء
        $defaultLng = config('maps.default_center.lng', 44.1910);

        return view('customer.addresses.create', compact('defaultLat', 'defaultLng'));
    }

    /**
     * حفظ عنوان جديد
     */
    public function store(AddressRequest $request): RedirectResponse|JsonResponse
{
    $customer = auth()->user()->customer;

    $address = $this->customerService->addAddress($customer, $request->validated())
        ?? $customer->addresses()->latest()->first();

    // ✅ استجابة JSON لطلبات AJAX (من المودال)
    if ($request->ajax() || $request->wantsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'تم إضافة العنوان بنجاح',
            'address' => [
                'id'                  => $address->id,
                'full_address'        => $address->full_address,
                'full_name'           => $address->full_name,
                'phone'               => $address->phone,
                'city'                => $address->city,
                'district'            => $address->district,
                'street'              => $address->street,
                'latitude'            => $address->latitude,
                'longitude'           => $address->longitude,
                'is_default_shipping' => (bool) $address->is_default_shipping,
            ],
        ], 201);
    }

    return redirect()
        ->route('customer.addresses.index')
        ->with('success', '✅ تمت إضافة العنوان بنجاح');
}

    /**
     * عرض صفحة تعديل عنوان
     */
    public function edit(Address $address): View
    {
        $this->authorizeOwnership($address);

        // ✅ تمرير الإحداثيات الحالية
        $defaultLat = $address->latitude ?? config('maps.default_center.lat', 15.3694);
        $defaultLng = $address->longitude ?? config('maps.default_center.lng', 44.1910);

        return view('customer.addresses.edit', compact('address', 'defaultLat', 'defaultLng'));
    }

    /**
     * تحديث عنوان
     */
    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        $this->authorizeOwnership($address);

        $this->customerService->updateAddress($address, $request->validated());

        return redirect()
            ->route('customer.addresses.index')
            ->with('success', '✅ تم تحديث العنوان بنجاح');
    }

    /**
     * حذف عنوان
     */
    public function destroy(Address $address): RedirectResponse
    {
        $this->authorizeOwnership($address);

        $this->customerService->deleteAddress($address);

        return redirect()
            ->route('customer.addresses.index')
            ->with('success', '✅ تم حذف العنوان بنجاح');
    }

    /**
     * تعيين عنوان كافتراضي للشحن
     */
    public function setDefault(Address $address): RedirectResponse
    {
        $this->authorizeOwnership($address);

        $customer = auth()->user()->customer;
        $this->customerService->setDefaultShipping($customer, $address);

        return back()->with('success', '✅ تم تعيين العنوان الافتراضي بنجاح');
    }

    /**
     * التحقق من ملكية العنوان للعميل الحالي
     */
    protected function authorizeOwnership(Address $address): void
    {
        $customer = auth()->user()->customer;

        if (!$customer || $address->customer_id !== $customer->id) {
            abort(403, 'غير مصرح لك بالوصول لهذا العنوان');
        }
    }
}