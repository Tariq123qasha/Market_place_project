@extends('layouts.app')
@section('title', 'إضافة مستخدم')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8" x-data="userForm('create')">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <a href="{{ route('admin.users.index') }}" class="relative shrink-0 group">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center group-hover:bg-white/25 transition-all">
                            <i class="fas fa-arrow-right text-white text-base sm:text-xl transition-transform group-hover:translate-x-1"></i>
                        </div>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إضافة مستخدم جديد</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> سيتم إنشاء الكيانات المرتبطة تلقائياً حسب النوع</p>
                    </div>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data" class="max-w-4xl mx-auto w-full">
            @csrf
            @include('admin.users.partials.form-fields', ['user' => null])
        </form>
    </div>
</div>
@include('admin.users.partials.form-script')
@endsection