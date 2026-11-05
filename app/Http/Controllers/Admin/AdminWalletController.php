<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DepositRequest;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use App\Models\WithdrawalRequest;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminWalletController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    /**
     * عرض جميع المحافظ.
     */
    public function index(Request $request): View
    {
        $wallets = Wallet::with('user')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, function ($q) use ($request) {
                $q->whereHas('user', fn($uq) => $uq->where('email', 'like', "%{$request->search}%")
                    ->orWhere('phone', 'like', "%{$request->search}%"));
            })
            ->latest()
            ->paginate(20);

        return view('admin.wallets.index', compact('wallets'));
    }

    /**
     * عرض تفاصيل محفظة وكشف حساب.
     */
    public function show(Wallet $wallet): View
    {
        $wallet->load('user', 'transactions');
        $transactions = $wallet->transactions()->latest()->paginate(20);

        return view('admin.wallets.show', compact('wallet', 'transactions'));
    }

    /**
     * إضافة رصيد يدوي.
     */
    public function credit(Request $request, Wallet $wallet): RedirectResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
        ]);

        try {
            $this->walletService->credit($wallet, $request->amount, 'adjustment', [
                'description' => $request->description,
                'created_by' => auth()->id(),
            ]);

            return back()->with('success', 'تم إضافة الرصيد بنجاح');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * خصم رصيد يدوي.
     */
    public function debit(Request $request, Wallet $wallet): RedirectResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
        ]);

        try {
            $this->walletService->debit($wallet, $request->amount, 'adjustment', [
                'description' => $request->description,
                'created_by' => auth()->id(),
            ]);

            return back()->with('success', 'تم خصم الرصيد بنجاح');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * تجميد محفظة.
     */
    public function freeze(Request $request, Wallet $wallet): RedirectResponse
    {
        $request->validate(['reason' => 'required|string|max:255']);

        $this->walletService->freeze($wallet, $request->reason);

        return back()->with('success', 'تم تجميد المحفظة');
    }

    /**
     * فك تجميد محفظة.
     */
    public function unfreeze(Wallet $wallet): RedirectResponse
    {
        $this->walletService->unfreeze($wallet);

        return back()->with('success', 'تم فك تجميد المحفظة');
    }

    /**
     * عرض طلبات السحب.
     */
    public function withdrawals(Request $request): View
    {
        $withdrawals = WithdrawalRequest::with(['wallet.user', 'branch'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return view('admin.wallets.withdrawals', compact('withdrawals'));
    }

    /**
     * مراجعة طلب سحب (موافقة/رفض).
     */
    public function reviewWithdrawal(Request $request, WithdrawalRequest $withdrawal): RedirectResponse
    {
        $request->validate([
            'status' => 'required|in:processing,completed,failed,cancelled',
            'review_notes' => 'nullable|string|max:500',
            'external_reference' => 'nullable|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($request, $withdrawal) {
                $wallet = $withdrawal->wallet;

                if ($request->status === 'completed') {
                    // خصم من المجمد وتحويل إلى مسحوب
                    $wallet->decrement('frozen_balance', $withdrawal->amount);
                    $wallet->increment('total_withdrawn', $withdrawal->amount);

                    $this->walletService->debit($wallet, $withdrawal->amount, 'withdrawal', [
                        'description' => "سحب رقم {$withdrawal->withdrawal_number}",
                        'external_reference' => $request->external_reference,
                    ]);
                } elseif ($request->status === 'cancelled') {
                    // إعادة المبلغ المجمد إلى المتاح
                    $wallet->decrement('frozen_balance', $withdrawal->amount);
                    $wallet->increment('available_balance', $withdrawal->amount);
                }

                $withdrawal->update([
                    'status' => $request->status,
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                    'review_notes' => $request->review_notes,
                    'external_reference' => $request->external_reference,
                    'processed_at' => $request->status === 'completed' ? now() : null,
                ]);
            });

            return back()->with('success', 'تم تحديث حالة طلب السحب');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض طلبات الإيداع اليدوية.
     */
    public function deposits(Request $request): View
    {
        $deposits = DepositRequest::with('wallet.user')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return view('admin.wallets.deposits', compact('deposits'));
    }

    /**
     * مراجعة طلب إيداع.
     */
    public function reviewDeposit(Request $request, DepositRequest $deposit): RedirectResponse
    {
        $request->validate([
            'status' => 'required|in:confirmed,rejected',
            'review_notes' => 'nullable|string|max:500',
        ]);

        try {
            if ($request->status === 'confirmed') {
                $this->walletService->credit($deposit->wallet, $deposit->amount, 'deposit', [
                    'description' => "تأكيد إيداع رقم {$deposit->deposit_number}",
                    'external_reference' => $deposit->transfer_reference,
                ]);
            }

            $deposit->update([
                'status' => $request->status,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $request->review_notes,
            ]);

            return back()->with('success', 'تم تحديث حالة طلب الإيداع');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}