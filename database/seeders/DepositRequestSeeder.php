<?php

namespace Database\Seeders;

use App\Models\DepositRequest;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DepositRequestSeeder extends Seeder
{
    /**
     * طلبات إيداع بنكي بحالات مختلفة
     */
    public function run(): void
    {
        $wallets = Wallet::whereHas('user', function ($q) {
            $q->whereIn('user_type', ['customer', 'branch']);
        })->take(8)->get();

        if ($wallets->isEmpty()) {
            $this->command->warn('⏭️ No eligible wallets');
            return;
        }

        $statuses = ['pending', 'pending', 'confirmed', 'rejected'];
        $created = 0;

        foreach ($wallets as $idx => $wallet) {
            // Skip if wallet already has pending/confirmed deposits
            if (DepositRequest::where('wallet_id', $wallet->id)->exists()) {
                continue;
            }

            DB::transaction(function () use ($wallet, $idx, $statuses, &$created) {
                $status = $statuses[$idx % count($statuses)];
                $amount = rand(100, 2000);
                $createdAt = now()->subDays(rand(1, 15));

                $reviewedBy = null;
                $reviewedAt = null;
                $reviewNotes = null;

                if (in_array($status, ['confirmed', 'rejected'], true)) {
                    $reviewedBy = User::where('user_type', 'super_admin')->value('id');
                    $reviewedAt = $createdAt->copy()->addHours(24);
                    $reviewNotes = $status === 'confirmed'
                        ? 'تم التحقق من التحويل البنكي'
                        : 'لم يتم العثور على التحويل';
                }

                DepositRequest::create([
                    'deposit_number'    => 'DEP-' . $createdAt->format('Ymd') . '-' . strtoupper(Str::random(6)),
                    'wallet_id'         => $wallet->id,
                    'amount'            => $amount,
                    'method'            => 'bank_transfer',
                    'sender_name'       => $wallet->user?->full_name ?? 'غير معروف',
                    'sender_bank'       => ['الراجحي', 'الأهلي', 'الرياض', 'سامبا'][rand(0, 3)],
                    'transfer_date'     => $createdAt->toDateString(),
                    'transfer_reference'=> 'TRF-' . strtoupper(Str::random(10)),
                    'receipt_image'     => 'https://placehold.co/600x800/4f46e5/ffffff?text=Receipt',
                    'status'            => $status,
                    'reviewed_by'       => $reviewedBy,
                    'reviewed_at'       => $reviewedAt,
                    'review_notes'      => $reviewNotes,
                    'rejection_reason'  => $status === 'rejected' ? 'لم يتم العثور على التحويل البنكي' : null,
                    'created_at'        => $createdAt,
                    'updated_at'        => $reviewedAt ?? $createdAt,
                ]);

                $created++;
            });
        }

        $this->command->info('');
        $this->command->info("✅ Deposit requests: {$created} new, " . DepositRequest::count() . " total");
    }
}