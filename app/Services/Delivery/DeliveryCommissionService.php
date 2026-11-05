<?php

namespace App\Services\Delivery;

use App\Enums\Delivery\CommissionType;
use App\Models\DeliveryAgent;
use App\Models\DeliveryCommission;
use App\Models\DeliveryTask;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DeliveryCommissionService — إدارة عمولات المندوبين.
 */
class DeliveryCommissionService
{
    public function __construct(
        protected WalletService $wallets,
    ) {}

    /**
     * حساب عمولة مهمة مُسلّمة.
     */
    public function calculate(DeliveryTask $task): array
    {
        $agent = $task->agent;

        $base = match ($agent->commission_type->value ?? 'per_task') {
            'per_task'    => (float) $agent->commission_value,
            'percentage'  => (float) ($task->task_value * $agent->commission_value / 100),
            'hybrid'      => (float) ($agent->commission_value + ($task->task_value * 0.02)),
            default       => 0,
        };

        // مكافأة الإسناد الذاتي
        $bonus = 0;
        if ($task->assignment_method === 'self') {
            $bonus = config('delivery.self_assign_bonus_per_task', 5);
        }

        // مكافأة عدم تأخر SLA
        if (!$task->sla_breached && $task->delivered_at && $task->due_at && $task->delivered_at->lt($task->due_at)) {
            $bonus += 3;
        }

        return [
            'base'   => round($base, 2),
            'bonus'  => round($bonus, 2),
            'total'  => round($base + $bonus, 2),
        ];
    }

    /**
     * تسجيل العمولة (pending — تُحرر بعد فترة الاحتفاظ).
     */
    public function creditForTask(DeliveryTask $task): ?DeliveryCommission
    {
        if (!$task->agent_id) return null;

        $existing = DeliveryCommission::where('task_id', $task->id)
            ->where('type', CommissionType::PER_TASK->value)
            ->first();

        if ($existing) return $existing;

        $calc = $this->calculate($task);

        return DB::transaction(function () use ($task, $calc) {
            $commission = DeliveryCommission::create([
                'agent_id'         => $task->agent_id,
                'task_id'          => $task->id,
                'type'             => CommissionType::PER_TASK->value,
                'amount'           => $calc['base'],
                'description'      => "عمولة مهمة {$task->task_number}",
                'calculation_meta' => $calc,
                'status'           => 'approved',
                'approved_at'      => now(),
            ]);

            if ($calc['bonus'] > 0) {
                DeliveryCommission::create([
                    'agent_id'         => $task->agent_id,
                    'task_id'          => $task->id,
                    'type'             => $task->assignment_method === 'self'
                        ? CommissionType::SELF_ASSIGN_BONUS->value
                        : CommissionType::PERFORMANCE_BONUS->value,
                    'amount'           => $calc['bonus'],
                    'description'      => 'مكافأة',
                    'status'           => 'approved',
                    'approved_at'      => now(),
                ]);
            }

            // إيداع مؤقت في pending_balance
            $wallet = $this->ensureWallet($task->agent);
            $this->wallets->credit($wallet, $calc['total'], 'earning', [
                'description'    => "أرباح مهمة {$task->task_number} (معلقة)",
                'reference_type' => 'delivery_task',
                'reference_id'   => $task->id,
            ]);

            return $commission;
        });
    }

    /**
     * تحرير العمولات المعلقة (بعد فترة الاحتفاظ).
     */
    public function releaseHeldCommissions(DeliveryAgent $agent): int
    {
        $holdingDays = config('delivery.holding_period_days', 7);
        $cutoff = now()->subDays($holdingDays);

        $released = 0;
        $wallet = $this->ensureWallet($agent);

        DeliveryCommission::where('agent_id', $agent->id)
            ->where('status', 'approved')
            ->where('created_at', '<=', $cutoff)
            ->whereNull('released_at')
            ->chunk(100, function ($commissions) use ($wallet, &$released) {
                foreach ($commissions as $commission) {
                    try {
                        DB::transaction(function () use ($commission, $wallet) {
                            $wallet->decrement('pending_balance', $commission->amount);
                            $wallet->increment('available_balance', $commission->amount);
                            $wallet->increment('total_earned', $commission->amount);

                            $commission->update(['released_at' => now()]);

                            WalletTransaction::create([
                                'transaction_id' => 'WTX-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::ulid()),
                                'wallet_id'      => $wallet->id,
                                'type'           => 'earning_release',
                                'amount'         => $commission->amount,
                                'balance_before' => $wallet->available_balance - $commission->amount,
                                'balance_after'  => $wallet->available_balance,
                                'status'         => 'completed',
                                'reference_type' => 'delivery_commission',
                                'reference_id'   => $commission->id,
                                'description'    => 'تحرير عمولة',
                            ]);
                        });
                        $released++;
                    } catch (\Throwable $e) {
                        Log::error('Commission release failed', [
                            'commission_id' => $commission->id,
                            'error'         => $e->getMessage(),
                        ]);
                    }
                }
            });

        return $released;
    }

    /**
     * تطبيق مكافأة.
     */
    public function applyBonus(DeliveryAgent $agent, CommissionType $type, float $amount, string $description): DeliveryCommission
    {
        return DB::transaction(function () use ($agent, $type, $amount, $description) {
            $commission = DeliveryCommission::create([
                'agent_id'    => $agent->id,
                'type'        => $type->value,
                'amount'      => $amount,
                'description' => $description,
                'status'      => 'approved',
                'approved_at' => now(),
            ]);

            $wallet = $this->ensureWallet($agent);
            $this->wallets->credit($wallet, $amount, 'bonus', [
                'description'    => $description,
                'reference_type' => 'delivery_commission',
                'reference_id'   => $commission->id,
            ]);

            return $commission;
        });
    }

    /**
     * تطبيق خصم.
     */
    public function applyPenalty(DeliveryAgent $agent, CommissionType $type, float $amount, string $description): DeliveryCommission
    {
        return DB::transaction(function () use ($agent, $type, $amount, $description) {
            $commission = DeliveryCommission::create([
                'agent_id'    => $agent->id,
                'type'        => $type->value,
                'amount'      => -abs($amount),
                'description' => $description,
                'status'      => 'approved',
                'approved_at' => now(),
            ]);

            $wallet = $this->ensureWallet($agent);
            try {
                $this->wallets->debit($wallet, abs($amount), 'penalty', [
                    'description'    => $description,
                    'reference_type' => 'delivery_commission',
                    'reference_id'   => $commission->id,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Penalty debit failed (insufficient balance)', [
                    'agent_id' => $agent->id,
                    'amount'   => $amount,
                ]);
            }

            return $commission;
        });
    }

    protected function ensureWallet(DeliveryAgent $agent): Wallet
    {
        return $this->wallets->createWallet($agent->user);
    }
}