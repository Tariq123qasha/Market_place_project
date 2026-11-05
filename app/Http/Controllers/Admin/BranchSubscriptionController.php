<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BranchSubscription;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BranchSubscriptionController extends Controller
{
    /**
     * عرض جميع اشتراكات الفروع.
     */
    public function index(Request $request): View
    {
        $subscriptions = BranchSubscription::with(['branch.user', 'plan'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return view('admin.subscriptions.branches', compact('subscriptions'));
    }

    /**
     * إلغاء اشتراك.
     */
    public function cancel(BranchSubscription $subscription): RedirectResponse
    {
        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => 'إلغاء إداري',
        ]);

        return back()->with('success', 'تم إلغاء الاشتراك');
    }

    /**
     * إعادة محاولة تحصيل اشتراك متأخر.
     */
    public function retry(BranchSubscription $subscription): RedirectResponse
    {
        // منطق إعادة المحاولة قد يستدعي CollectSubscriptionFees
        $subscription->update(['status' => 'active']);

        return back()->with('success', 'تمت إعادة تنشيط الاشتراك');
    }
}