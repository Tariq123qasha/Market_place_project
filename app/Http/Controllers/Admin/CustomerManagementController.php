<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerManagementController extends Controller
{
    /**
     * عرض جميع العملاء
     */
    public function index(Request $request): View
    {
        $customers = User::where('user_type', 'customer')
            ->when($request->status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->when($request->search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20);

        return view('admin.customers.index', compact('customers'));
    }

    /**
     * عرض تفاصيل عميل
     */
    public function show(User $customer): View
    {
        $customer->load('customer.addresses');
        return view('admin.customers.show', compact('customer'));
    }

    /**
     * تعطيل عميل
     */
    public function suspend(Request $request, User $customer): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $customer->update([
            'status' => 'suspended',
            'suspended_reason' => $request->reason,
            'suspended_at' => now(),
        ]);

        return redirect()->route('admin.customers.index')
            ->with('success', 'تم تعليق العميل بنجاح');
    }

    /**
     * إعادة تنشيط عميل
     */
    public function reactivate(User $customer): RedirectResponse
    {
        $customer->update([
            'status' => 'active',
            'suspended_reason' => null,
            'suspended_at' => null,
        ]);

        return redirect()->route('admin.customers.index')
            ->with('success', 'تم إعادة تنشيط العميل بنجاح');
    }
}