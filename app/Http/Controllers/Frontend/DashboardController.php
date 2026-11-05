<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * عرض لوحة التحكم حسب نوع المستخدم.
     *
     * - Admin/Super Admin → /admin
     * - Branch → /branch
     * - Support → /support
     * - Delivery Agent → /agent  ✅ جديد
     * - Customer → الصفحة الحالية
     */
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        return match ($user->user_type) {
            'super_admin', 'admin' => redirect()->route('admin.dashboard'),
            'branch'               => redirect()->route('branch.dashboard'),
            'support'              => redirect()->route('support.dashboard'),
            'delivery_agent'       => redirect()->route('agent.dashboard'),  // ✅ جديد
            default                => $this->customerDashboard($user),
        };
    }

    /**
     * لوحة العميل.
     */
    protected function customerDashboard($user): View
    {
        // ✅ إن لم يكن للمستخدم سجل customer، لا يمكن عرض الصفحة
        if (!$user->customer) {
            abort(403, 'هذه الصفحة مخصصة للعملاء فقط.');
        }

        return view('frontend.dashboard', compact('user'));
    }
}