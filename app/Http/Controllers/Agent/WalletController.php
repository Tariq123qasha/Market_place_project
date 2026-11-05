<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\DeliveryCommission;
use App\Models\WithdrawalRequest;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(protected WalletService $walletService) {}

    public function index(Request $request): View
    {
        $agent  = auth()->user()->deliveryAgent;
        $wallet = $agent->user->wallet
            ?? $this->walletService->createWallet($agent->user);

        $commissions = DeliveryCommission::where('agent_id', $agent->id)
            ->with('task')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // ✅ القيم من الإعدادات
        $minWithdrawalAmount = (float) config('delivery.min_withdrawal_amount', 100);
        $holdingPeriodDays   = (int)   config('delivery.holding_period_days', 7);
        $withdrawableBalance = (float) ($wallet->available_balance ?? 0);

        return view('agent.wallet.index', compact(
            'agent',
            'wallet',
            'commissions',
            'minWithdrawalAmount',
            'holdingPeriodDays',
            'withdrawableBalance'
        ));
    }

    public function withdraw(Request $request): RedirectResponse
    {
        $minAmount = (float) config('delivery.min_withdrawal_amount', 100);

        $data = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'min:' . $minAmount,
                'max:' . ($agent = auth()->user()->deliveryAgent)->user->wallet->available_balance,
            ],
        ], [
            'amount.min' => "الحد الأدنى للسحب {$minAmount} ر.س",
            'amount.max' => 'المبلغ المطلوب يتجاوز الرصيد المتاح',
        ]);

        $agent  = auth()->user()->deliveryAgent;
        $wallet = $agent->user->wallet;

        if (!$wallet || $wallet->available_balance < $data['amount']) {
            return back()->with('error', 'الرصيد غير كافٍ.');
        }

        // ✅ التحقق من عدم وجود طلب قيد المعالجة
        $pendingExists = WithdrawalRequest::where('wallet_id', $wallet->id)
            ->whereIn('status', ['pending', 'processing'])
            ->exists();

        if ($pendingExists) {
            return back()->with('error', 'لديك طلب سحب قيد المعالجة.');
        }

        WithdrawalRequest::create([
            'withdrawal_number' => 'WTH-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'wallet_id'         => $wallet->id,
            'branch_id'         => null, // agent-specific
            'amount'            => $data['amount'],
            'fee'               => 0,
            'net_amount'        => $data['amount'],
            'method'            => 'bank_transfer',
            'bank_name'         => $agent->bank_name,
            'bank_iban'         => $agent->bank_iban,
            'bank_account_name' => $agent->bank_account_name,
            'status'            => 'pending',
        ]);

        return back()->with('success', 'تم إرسال طلب السحب. سيُراجع خلال 2-5 أيام.');
    }
}