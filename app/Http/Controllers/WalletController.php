<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Services\PaymentService;
use App\Services\SettingsService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    /**
     * حدود الإيداع الافتراضية (يمكن نقلها للإعدادات لاحقاً).
     */
    protected const MIN_DEPOSIT = 50;
    protected const MAX_DEPOSIT = 50000;
    protected const MIN_WITHDRAWAL = 100;

    public function __construct(
        protected WalletService $walletService,
        protected PaymentService $paymentService,
        protected SettingsService $settingsService
    ) {}

    /**
     * عرض المحفظة وكشف الحساب.
     */
    public function index(Request $request): View
{
    $wallet = auth()->user()->wallet;

    if (!$wallet) {
        $wallet = $this->walletService->createWallet(auth()->user());
    }

    // ✅ Stats منفصلة
    $stats = [
        'available' => (float) $wallet->available_balance,
        'pending'   => (float) $wallet->pending_balance,
        'frozen'    => (float) $wallet->frozen_balance,
        'earned'    => (float) $wallet->total_earned,
        'withdrawn' => (float) $wallet->total_withdrawn,
        'deposited' => (float) $wallet->total_deposited,
        'spent'     => (float) $wallet->total_spent,
    ];

    // ✅ عدد الحركات لكل نوع رصيد
    $countByType = \App\Models\WalletTransaction::where('wallet_id', $wallet->id)
        ->selectRaw('affects_balance_type, COUNT(*) as cnt')
        ->groupBy('affects_balance_type')
        ->pluck('cnt', 'affects_balance_type')
        ->toArray();

    // ✅ Pass 'affects_balance_type' filter
    $transactions = $this->walletService->getStatement($wallet, $request->only([
        'type', 'affects_balance_type', 'date_from', 'date_to', 'min_amount', 'max_amount'
    ]));

    return view('wallet.index', compact('wallet', 'transactions', 'stats', 'countByType'));
}

    /**
     * عرض صفحة شحن المحفظة.
     */
    public function showDepositForm(): View
    {
        // ✅ طرق الدفع المتاحة للشحن (من الإعدادات)
        $codEnabled = $this->settingsService->get('payment', 'cod_enabled', true);
        $defaultCurrency = $this->settingsService->get('general', 'default_currency', 'SAR');

        return view('wallet.deposit', [
            'minDeposit' => self::MIN_DEPOSIT,
            'maxDeposit' => self::MAX_DEPOSIT,
            'defaultCurrency' => $defaultCurrency,
        ]);
    }

    /**
     * معالجة شحن المحفظة (بطاقة أو تحويل بنكي).
     */
    public function deposit(Request $request): RedirectResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:' . self::MIN_DEPOSIT . '|max:' . self::MAX_DEPOSIT,
            'payment_method' => 'required|in:card,wallet,bank_transfer',
            'sender_name' => 'nullable|string|max:150',
            'sender_bank' => 'nullable|string|max:100',
            'transfer_date' => 'nullable|date',
            'receipt' => 'nullable|image|max:2048',
        ], [
            'amount.min' => 'الحد الأدنى للشحن هو ' . self::MIN_DEPOSIT,
            'amount.max' => 'الحد الأقصى للشحن هو ' . self::MAX_DEPOSIT,
        ]);

        $wallet = auth()->user()->wallet;

        try {
            // التحويل البنكي - يدوي
            if ($request->payment_method === 'bank_transfer') {
                $receiptPath = $request->file('receipt')?->store('deposits', 'public');

                DepositRequest::create([
                    'deposit_number' => 'DEP-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                    'wallet_id' => $wallet->id,
                    'amount' => $request->amount,
                    'method' => 'bank_transfer',
                    'sender_name' => $request->sender_name,
                    'sender_bank' => $request->sender_bank,
                    'transfer_date' => $request->transfer_date,
                    'receipt_image' => $receiptPath ? asset('storage/' . $receiptPath) : null,
                    'status' => 'pending',
                ]);

                return redirect()->route('wallet.index')
                    ->with('success', 'تم تقديم طلب الشحن. سنراجعه ونؤكد الإيداع.');
            }

            // الدفع الفوري عبر البوابة (بطاقة/مدى)
            $paymentResult = $this->paymentService->chargeWallet(
                $wallet,
                $request->amount,
                $request->payment_method
            );

            if ($paymentResult['success']) {
                return redirect()->route('wallet.index')
                    ->with('success', 'تم شحن المحفظة بنجاح');
            }

            return back()->with('error', $paymentResult['message'] ?? 'فشل الدفع');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض صفحة طلب سحب (للفروع).
     */
    public function showWithdrawForm(): View|RedirectResponse
    {
        if (!auth()->user()->isBranch()) {
            return redirect()->route('wallet.index')->with('error', 'غير مصرح');
        }

        $wallet = auth()->user()->wallet;
        $branch = auth()->user()->branch;
        $defaultCurrency = $this->settingsService->get('general', 'default_currency', 'SAR');

        return view('wallet.withdraw', [
            'wallet' => $wallet,
            'branch' => $branch,
            'minWithdrawal' => self::MIN_WITHDRAWAL,
            'defaultCurrency' => $defaultCurrency,
        ]);
    }

    /**
     * معالجة طلب سحب.
     */
    public function withdraw(Request $request): RedirectResponse
    {
        if (!auth()->user()->isBranch()) {
            return redirect()->route('wallet.index')->with('error', 'غير مصرح');
        }

        $request->validate([
            'amount' => 'required|numeric|min:' . self::MIN_WITHDRAWAL,
            'method' => 'required|in:bank_transfer,paypal,western_union,other',
            'bank_name' => 'required_if:method,bank_transfer|string|max:100',
            'bank_iban' => 'required_if:method,bank_transfer|string|max:34',
            'bank_account_name' => 'required_if:method,bank_transfer|string|max:150',
        ], [
            'amount.min' => 'الحد الأدنى للسحب هو ' . self::MIN_WITHDRAWAL,
        ]);

        $wallet = auth()->user()->wallet;
        $branch = auth()->user()->branch;

        try {
            $existing = WithdrawalRequest::where('wallet_id', $wallet->id)
                ->whereIn('status', ['pending', 'processing'])
                ->exists();

            if ($existing) {
                return back()->with('error', 'لديك طلب سحب قيد المعالجة');
            }

            $fee = $this->calculateWithdrawalFee($request->amount);
            $netAmount = $request->amount - $fee;

            if ($wallet->available_balance < $request->amount) {
                return back()->with('error', 'الرصيد المتاح غير كافٍ');
            }

            // ✅ تجميد المبلغ (بدون خصمه الفعلي)
            $wallet->decrement('available_balance', $request->amount);
            $wallet->increment('frozen_balance', $request->amount);

            $withdrawal = WithdrawalRequest::create([
                'withdrawal_number' => 'WTH-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                'wallet_id' => $wallet->id,
                'branch_id' => $branch->id,
                'amount' => $request->amount,
                'fee' => $fee,
                'net_amount' => $netAmount,
                'method' => $request->method,
                'bank_name' => $request->bank_name,
                'bank_iban' => $request->bank_iban,
                'bank_account_name' => $request->bank_account_name,
                'status' => 'pending',
            ]);

            return redirect()->route('wallet.index')
                ->with('success', 'تم تقديم طلب السحب رقم ' . $withdrawal->withdrawal_number);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * حساب رسوم السحب (2% بحد أدنى 5 ريال).
     */
    private function calculateWithdrawalFee(float $amount): float
    {
        $feePercent = 0.02;
        $fee = $amount * $feePercent;
        $fee = max($fee, 5.00);
        return round($fee, 2);
    }
}