@extends('layouts.app')
@section('title', 'تذكرة جديدة')
@section('content')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-3xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-4 sm:space-y-5">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-plus-circle text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight">إنشاء تذكرة دعم</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">سيقوم فريقنا بالرد في أقرب وقت</p>
                </div>
            </div>
        </div>

        {{-- Form --}}
        <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6 space-y-4 sm:space-y-5">
            @csrf

            {{-- Type + Department --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">نوع التذكرة</label>
                    <select name="type" required
                            class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                        <option value="complaint">شكوى</option>
                        <option value="inquiry">استفسار</option>
                        <option value="technical_issue">مشكلة تقنية</option>
                        <option value="suggestion">اقتراح</option>
                        <option value="refund_request">طلب استرداد</option>
                        <option value="other">أخرى</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">القسم</label>
                    <select name="department" required
                            class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                        <option value="orders">الطلبات</option>
                        <option value="payments">المدفوعات</option>
                        <option value="shipping">الشحن</option>
                        <option value="products">المنتجات</option>
                        <option value="technical">تقني</option>
                        <option value="general">عام</option>
                    </select>
                </div>
            </div>

            {{-- Priority --}}
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الأولوية</label>
                <select name="priority"
                        class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                    <option value="low">منخفضة</option>
                    <option value="medium" selected>متوسطة</option>
                    <option value="high">عالية</option>
                </select>
            </div>

            {{-- Subject --}}
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الموضوع</label>
                <input type="text" name="subject" required
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
            </div>

            {{-- Description --}}
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
                <textarea name="description" rows="5" required
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none"></textarea>
            </div>

            {{-- Hidden Fields --}}
            @if(request('order_id'))
            <input type="hidden" name="order_id" value="{{ request('order_id') }}">
            @endif
            @if(request('product_id'))
            <input type="hidden" name="product_id" value="{{ request('product_id') }}">
            @endif

            {{-- Attachments --}}
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">المرفقات (حتى 5 ملفات)</label>
                <input type="file" name="attachments[]" multiple
                       class="w-full text-sm text-slate-600 file:me-3 file:min-h-[40px] file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-bold file:cursor-pointer hover:file:bg-indigo-100 transition-all">
            </div>

            {{-- Submit --}}
            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                <i class="fas fa-paper-plane text-xs"></i>
                <span>إرسال التذكرة</span>
            </button>
        </form>

    </div>
</div>
@endsection