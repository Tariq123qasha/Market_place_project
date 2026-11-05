<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\BranchSubscription;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    /**
     * عرض الخطط المتاحة للفرع.
     */
    public function index(): View
    {
        $branch = auth()->user()->branch;
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('position')->get();
        $currentSubscription = BranchSubscription::where('branch_id', $branch->id)
            ->where('status', 'active')
            ->with('plan')
            ->first();

        return view('branch.subscriptions.index', compact('plans', 'currentSubscription'));
    }

    /**
     * الاشتراك في خطة.
     */
    public function subscribe(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $branch = auth()->user()->branch;

        // التحقق من وجود اشتراك نشط
        $existing = BranchSubscription::where('branch_id', $branch->id)
            ->where('status', 'active')
            ->first();

        if ($existing) {
            return back()->with('error', 'لديك اشتراك نشط بالفعل. قم بإلغائه أولاً.');
        }

        // إذا كانت الخطة مجانية (السعر 0)
        if ($plan->price <= 0) {
            BranchSubscription::create([
                'branch_id' => $branch->id,
                'plan_id' => $plan->id,
                'starts_at' => now(),
                'ends_at' => $plan->billing_cycle === 'monthly' ? now()->addMonth() : ($plan->billing_cycle === 'quarterly' ? now()->addMonths(3) : now()->addYear()),
                'status' => 'active',
                'auto_renew' => true,
                'next_payment_at' => $plan->price > 0 ? now() : null,
            ]);

            return redirect()->route('branch.subscriptions.index')
                ->with('success', 'تم تفعيل الخطة المجانية بنجاح.');
        }

        // خطة مدفوعة: يجب شحن المحفظة ثم الاشتراك
        $wallet = $branch->user->wallet;
        if (!$wallet || $wallet->available_balance < $plan->price) {
            return back()->with('error', 'رصيد محفظتك غير كافٍ. يرجى شحن المحفظة أولاً.');
        }

        // خصم المبلغ وإنشاء الاشتراك
        $this->walletService->debit($wallet, $plan->price, 'fee', [
            'description' => "اشتراك في {$plan->name}",
            'reference_type' => 'subscription',
            'reference_id' => $plan->id,
        ]);

        BranchSubscription::create([
            'branch_id' => $branch->id,
            'plan_id' => $plan->id,
            'starts_at' => now(),
            'ends_at' => match($plan->billing_cycle) {
                'monthly' => now()->addMonth(),
                'quarterly' => now()->addMonths(3),
                'yearly' => now()->addYear(),
            },
            'status' => 'active',
            'auto_renew' => true,
            'last_payment_amount' => $plan->price,
            'last_payment_at' => now(),
            'next_payment_at' => match($plan->billing_cycle) {
                'monthly' => now()->addMonth(),
                'quarterly' => now()->addMonths(3),
                'yearly' => now()->addYear(),
            },
        ]);

        return redirect()->route('branch.subscriptions.index')
            ->with('success', 'تم الاشتراك في الخطة بنجاح.');
    }

    /**
     * إلغاء الاشتراك الحالي.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $branch = auth()->user()->branch;
        $subscription = BranchSubscription::where('branch_id', $branch->id)
            ->where('status', 'active')
            ->first();

        if (!$subscription) {
            return back()->with('error', 'لا يوجد اشتراك نشط.');
        }

        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $request->input('reason', 'إلغاء من الفرع'),
        ]);

        return back()->with('success', 'تم إلغاء الاشتراك.');
    }
}