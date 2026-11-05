{{-- resources/views/payment/failed.blade.php --}}
@extends('layouts.app')

@section('title', 'فشل الدفع')

@section('content')
<div class="bg-gray-50 min-h-screen flex items-center justify-center py-12">
    <div class="max-w-lg mx-auto px-4">
        <div class="bg-white rounded-3xl shadow-xl border border-gray-100 p-8 text-center">
            <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-times text-red-600 text-4xl"></i>
            </div>
            
            <h1 class="text-2xl font-bold text-gray-900 mb-3">فشل الدفع</h1>
            <p class="text-gray-500 mb-6">عذراً، لم تتم عملية الدفع. يرجى المحاولة مرة أخرى.</p>
            
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ route('payment.show', $order) }}" 
                   class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-medium hover:bg-indigo-700 transition">
                    المحاولة مرة أخرى
                </a>
                <a href="{{ route('orders.show', $order) }}" 
                   class="px-6 py-3 bg-gray-100 text-gray-700 rounded-xl font-medium hover:bg-gray-200 transition">
                    العودة للطلب
                </a>
            </div>
        </div>
    </div>
</div>
@endsection