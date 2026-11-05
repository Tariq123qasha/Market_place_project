<?php

namespace App\Console\Commands;

use App\Models\ReturnRequest;
use App\Enums\ReturnStatus;
use Illuminate\Console\Command;

class AutoCloseInactiveReturns extends Command
{
    protected $signature = 'returns:auto-close-inactive';
    protected $description = 'إغلاق طلبات الإرجاع غير المكتملة تلقائياً بعد انتهاء المهلة';

    public function handle(): int
    {
        $count = 0;

        // العملاء الذين لم يعيدوا المنتج خلال 7 أيام بعد الموافقة
        $unshipped = ReturnRequest::where('status', ReturnStatus::AWAITING_RETURN->value)
            ->where('customer_return_deadline', '<', now())
            ->get();

        foreach ($unshipped as $return) {
            $return->update([
                'status' => ReturnStatus::CANCELLED->value,
                'cancelled_at' => now(),
            ]);

            \App\Models\ReturnActivityLog::create([
                'return_request_id' => $return->id,
                'action' => 'auto_cancelled',
                'new_status' => ReturnStatus::CANCELLED->value,
                'comment' => 'إلغاء تلقائي لعدم شحن المنتج في المهلة',
            ]);

            $return->customer->user->notify(new \App\Notifications\ReturnCancelled($return));
            $count++;
        }

        // الفروع الذين لم يردوا خلال 48 ساعة
        $stale = ReturnRequest::where('status', ReturnStatus::PENDING_REVIEW->value)
            ->where('branch_response_deadline', '<', now())
            ->get();

        foreach ($stale as $return) {
            $return->update([
                'status' => ReturnStatus::AWAITING_RETURN->value,
                'branch_decision' => \App\Enums\BranchDecision::APPROVED->value,
                'branch_decision_at' => now(),
                'branch_notes' => 'تمت الموافقة تلقائياً لعدم رد الفرع في المهلة',
                'customer_return_deadline' => now()->addDays(7),
            ]);

            \App\Models\ReturnActivityLog::create([
                'return_request_id' => $return->id,
                'action' => 'auto_approved',
                'new_status' => ReturnStatus::AWAITING_RETURN->value,
                'comment' => 'موافقة تلقائية لعدم رد الفرع',
            ]);

            $return->customer->user->notify(new \App\Notifications\ReturnApproved($return));
            $count++;
        }

        $this->info("تمت معالجة {$count} طلب إرجاع متأخر.");
        return self::SUCCESS;
    }
}