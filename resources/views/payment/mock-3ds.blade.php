@extends('layouts.app')

@section('title', 'محاكاة التحقق 3D Secure')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-slate-900 to-slate-800 flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl overflow-hidden">
        
        {{-- Header --}}
        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 p-6 text-white">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                    <i class="fas fa-shield-alt text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold">3D Secure</h2>
                    <p class="text-xs text-white/80">محاكاة للاختبار</p>
                </div>
            </div>
        </div>

        {{-- Body --}}
        <div class="p-6">
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6">
                <p class="text-amber-800 text-sm flex items-start gap-2">
                    <i class="fas fa-flask mt-0.5"></i>
                    <span>هذه صفحة اختبار. لا يوجد تحقق حقيقي.</span>
                </p>
            </div>

            <div class="space-y-3 mb-6 text-sm">
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">رقم المعاملة</span>
                    <span class="font-mono text-gray-900">{{ $transaction->transaction_id }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-500">المبلغ</span>
                    <span class="font-bold text-gray-900">
                        {{ number_format($transaction->amount, 2) }} {{ $transaction->currency }}
                    </span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-gray-500">البطاقة</span>
                    <span class="font-mono text-gray-900">
                        •••• {{ $transaction->card_last_four ?? '****' }}
                    </span>
                </div>
            </div>

            {{-- Actions --}}
            <form action="{{ route('payment.mock-3ds.verify', $transaction) }}" method="POST" class="space-y-3">
                @csrf
                <button type="submit" name="action" value="approve"
                        class="w-full py-3 bg-green-600 text-white rounded-xl hover:bg-green-700 transition font-bold flex items-center justify-center gap-2">
                    <i class="fas fa-check-circle"></i>
                    <span>قبول الدفع</span>
                </button>

                <button type="submit" name="action" value="reject"
                        class="w-full py-3 bg-red-600 text-white rounded-xl hover:bg-red-700 transition font-bold flex items-center justify-center gap-2">
                    <i class="fas fa-times-circle"></i>
                    <span>رفض الدفع</span>
                </button>
            </form>
        </div>

        {{-- Footer --}}
        <div class="bg-gray-50 px-6 py-4 text-center">
            <p class="text-xs text-gray-400">
                🔒 محاكاة آمنة - للتطوير والاختبار فقط
            </p>
        </div>
    </div>
</div>
@endsection