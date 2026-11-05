@extends('layouts.agent')
@section('title', 'الحوادث')
@section('page-title', 'الإبلاغ عن الحوادث')

@section('content')

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Hero Header --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-rose-950 to-slate-900 shadow-xl shadow-rose-950/10 p-5 sm:p-6 mb-4 sm:mb-6">
    <div class="absolute -top-24 -end-24 w-72 h-72 bg-rose-500/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

    <div class="relative flex items-center gap-3 sm:gap-4">
        <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-rose-400 to-orange-500 blur-md opacity-60"></div>
            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                <i class="fas fa-exclamation-triangle text-white text-base sm:text-xl"></i>
            </div>
        </div>
        <div class="min-w-0">
            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">الإبلاغ عن الحوادث</h1>
            <p class="text-[10px] sm:text-xs text-rose-200 mt-0.5 flex items-center gap-2">
                <i class="fas fa-info-circle text-[9px]"></i>
                <span>أبلغ عن أي مشكلة أثناء التوصيل</span>
            </p>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-4 sm:gap-6">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Report Form --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-rose-50 via-white to-rose-50/30 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-exclamation-triangle text-white text-xs"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm sm:text-base">بلاغ جديد</h3>
        </div>

        <form method="POST" action="{{ route('agent.incidents.store') }}" class="p-4 sm:p-5 space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع الحادث</label>
                <select name="incident_type" required
                        class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-50 outline-none transition-all">
                    @foreach(\App\Enums\Delivery\IncidentType::cases() as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">الخطورة</label>
                <div class="grid grid-cols-4 gap-2">
                    @foreach(['low' => 'منخفض', 'medium' => 'متوسط', 'high' => 'عالي', 'critical' => 'حرج'] as $val => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="severity" value="{{ $val }}" class="hidden peer" {{ $val === 'medium' ? 'checked' : '' }}>
                        <div class="text-center py-2 rounded-lg border-2 border-slate-200 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 text-xs font-bold text-slate-600 transition-all hover:border-indigo-300">
                            {{ $label }}
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">المهمة (اختياري)</label>
                <select name="task_id" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white outline-none transition-all">
                    <option value="">بدون مهمة</option>
                    @foreach($agent->tasks()->whereNotIn('status', ['delivered', 'cancelled'])->latest()->limit(10)->get() as $t)
                    <option value="{{ $t->id }}">{{ $t->task_number }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">الوصف</label>
                <textarea name="description" rows="4" required placeholder="اشرح الحادث بالتفصيل..."
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-50 outline-none transition-all resize-none"></textarea>
            </div>

            <button type="submit"
                    class="w-full min-h-[52px] px-6 py-3 bg-gradient-to-l from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-[0.98] transition-all inline-flex items-center justify-center gap-2">
                <i class="fas fa-paper-plane text-xs"></i>
                <span>إرسال البلاغ</span>
            </button>
        </form>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Previous Incidents --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="space-y-4">
        <h3 class="font-bold text-slate-900 flex items-center gap-2 text-sm sm:text-base">
            <i class="fas fa-history text-indigo-500"></i>
            <span>البلاغات السابقة</span>
        </h3>

        @forelse($incidents as $incident)
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between gap-2 mb-2">
                <div class="min-w-0 flex-1">
                    <span class="font-mono text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded font-bold">
                        {{ $incident->ticket_number }}
                    </span>
                    <p class="font-bold text-sm mt-1.5 text-slate-900 truncate">{{ $incident->subject }}</p>
                </div>
                <span @class([
                    'shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold ring-1',
                    'bg-emerald-100 text-emerald-700 ring-emerald-200/50' => $incident->status === 'resolved',
                    'bg-amber-100 text-amber-700 ring-amber-200/50' => $incident->status !== 'resolved',
                ])>
                    <span class="inline-flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                        {{ $incident->status }}
                    </span>
                </span>
            </div>
            <p class="text-[11px] text-slate-600 line-clamp-2 leading-relaxed">{{ $incident->description }}</p>
            <p class="text-[10px] text-slate-400 mt-2 inline-flex items-center gap-1">
                <i class="far fa-clock text-[9px]"></i>
                <span>{{ $incident->created_at->diffForHumans() }}</span>
            </p>
        </div>
        @empty
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-8 sm:p-12 text-center">
            <div class="w-16 h-16 mx-auto mb-3 bg-emerald-100 rounded-2xl flex items-center justify-center">
                <i class="fas fa-check-circle text-emerald-500 text-2xl"></i>
            </div>
            <p class="text-slate-700 font-bold text-sm">لا توجد بلاغات سابقة</p>
            <p class="text-[11px] text-slate-500 mt-1">كل شيء يسير على ما يرام 🎉</p>
        </div>
        @endforelse
    </div>
</div>

@endsection