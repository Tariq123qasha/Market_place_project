<?php

namespace App\Console\Commands;

use App\Models\BranchSubscription;
use App\Services\WalletService;
use Illuminate\Console\Command;

class CollectSubscriptionFees extends Command
{
    protected $signature = 'commissions:collect-subscription-fees';
    protected $description = 'تحصيل رسوم اشتراكات الفروع تلقائياً من محافظهم';

    public function handle(WalletService $walletService): int
    {
        $dueSubscriptions = BranchSubscription::with('branch.user.wallet', 'plan')
            ->where('status', 'active')
            ->where('next_payment_at', '<=', now())
            ->get();

        $successCount = 0;
        $failCount = 0;

        foreach ($dueSubscriptions as $subscription) {
            try {
                $wallet = $subscription->branch->user->wallet;

                if (!$wallet || $wallet->available_balance < $subscription->plan->price) {
                    // لا يوجد رصيد كافٍ
                    $subscription->update(['status' => 'past_due']);

                    $subscription->branch->user->notify(
                        new \App\Notifications\SubscriptionPaymentFailedNotification($subscription)
                    );

                    $failCount++;
                    continue;
                }

                // خصم المبلغ
                $walletService->debit($wallet, $subscription->plan->price, 'fee', [
                    'description' => "رسوم اشتراك {$subscription->plan->name} - " . now()->format('F Y'),
                    'reference_type' => 'subscription',
                    'reference_id' => $subscription->id,
                ]);

                // تحديث الاشتراك
                $subscription->update([
                    'last_payment_amount' => $subscription->plan->price,
                    'last_payment_at' => now(),
                    'next_payment_at' => $this->calculateNextPayment($subscription),
                ]);

                $successCount++;
            } catch (\Exception $e) {
                \Log::error('Subscription fee collection failed', [
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);
                $failCount++;
            }
        }

        $this->info("تم تحصيل رسوم {$successCount} اشتراك بنجاح، وفشل {$failCount} اشتراك.");

        return Command::SUCCESS;
    }

    /**
     * حساب تاريخ الدفع التالي بناءً على دورة الفوترة.
     */
    private function calculateNextPayment(BranchSubscription $subscription): \Carbon\Carbon
    {
        return match ($subscription->plan->billing_cycle) {
            'monthly' => now()->addMonth(),
            'quarterly' => now()->addMonths(3),
            'yearly' => now()->addYear(),
        };
    }
}