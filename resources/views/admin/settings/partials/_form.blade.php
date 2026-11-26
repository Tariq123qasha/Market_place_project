{{-- resources/views/admin/settings/partials/_form.blade.php --}}
@php
    $groupConfig = config("settings.{$group}", []);
    $sections    = $groupConfig['sections'] ?? [];
    $groupName   = $groupConfig['name'] ?? ucfirst($group);
    $groupIcon   = $groupConfig['icon'] ?? 'fa-cog';
@endphp

<form action="{{ route('admin.settings.update', $group) }}"
      method="POST"
      enctype="multipart/form-data"
      class="space-y-4 sm:space-y-5"
      @submit.prevent="submitForm($event.target)">
    @csrf
    @method('PUT')

    {{-- Group Header --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
        <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>
        <div class="relative flex items-center gap-3 sm:gap-4">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                    <i class="fas {{ $groupIcon }} text-white text-base sm:text-xl"></i>
                </div>
            </div>
            <div class="min-w-0">
                <h2 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $groupName }}</h2>
                <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                    @php $totalFields = collect($sections)->sum(fn($s) => count($s['fields'] ?? [])); @endphp
                    <span class="tabular-nums"><i class="fas fa-sliders-h text-[9px] me-1"></i>{{ $totalFields }} إعداد</span>
                    @if(count($sections) > 1)
                    <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                    <span class="tabular-nums"><i class="fas fa-layer-group text-[9px] me-1"></i>{{ count($sections) }} أقسام</span>
                    @endif
                </p>
            </div>
        </div>
    </div>

    @if(empty($sections))
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                @foreach($settings as $key => $value)
                    @include('admin.settings.partials.field', [
                        'key' => $key, 'value' => $value,
                        'fieldCfg' => ['label' => ucwords(str_replace('_', ' ', $key)), 'type' => null],
                    ])
                @endforeach
            </div>
        </div>
    @else
        @foreach($sections as $sectionKey => $section)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden" x-data="{ open: true }">
            <button type="button" @click="open = !open" class="group w-full p-4 sm:p-5 bg-gradient-to-l from-slate-50 via-white to-slate-50 border-b border-slate-100 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors duration-200">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas {{ $section['icon'] ?? 'fa-cog' }} text-white text-sm"></i>
                    </div>
                    <div class="text-start min-w-0">
                        <h3 class="font-bold text-slate-900 text-xs sm:text-sm md:text-base truncate">{{ $section['name'] }}</h3>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5"><i class="fas fa-sliders-h text-[9px] me-1"></i>{{ count($section['fields'] ?? []) }} حقل</p>
                    </div>
                </div>
                <div class="shrink-0">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 group-hover:bg-slate-200">
                        <i class="fas fa-chevron-down text-slate-500 text-xs transition-transform duration-300" :class="open ? 'rotate-180' : ''"></i>
                    </span>
                </div>
            </button>
            <div x-show="open" x-collapse class="p-4 sm:p-5 md:p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                    @foreach($section['fields'] as $key => $fieldCfg)
                        @php $value = $settings[$key] ?? null; @endphp
                        @include('admin.settings.partials.field', ['key' => $key, 'value' => $value, 'fieldCfg' => $fieldCfg])
                    @endforeach
                </div>
            </div>
        </div>
        @endforeach
    @endif

    {{-- Sticky Save Bar --}}
    <div class="sticky bottom-4 z-40 bg-white/95 backdrop-blur-md rounded-2xl border-2 border-indigo-100 shadow-2xl p-3.5 sm:p-4 mt-6">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center shrink-0">
                    <i class="fas fa-shield-alt text-white text-xs"></i>
                </div>
                <p class="text-[10px] sm:text-xs text-slate-600">كل تعديل يُسجَّل في <a href="{{ route('admin.settings.audit-log') }}" class="text-indigo-600 font-bold hover:underline">سجل التغييرات</a></p>
            </div>
            <div class="flex gap-2 shrink-0">
                <a href="{{ route('admin.settings.index', $group) }}" class="inline-flex items-center justify-center min-h-[44px] px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs sm:text-sm rounded-xl transition-all">
                    <i class="fas fa-redo text-xs me-2"></i> إعادة تعيين
                </a>
                <button type="submit" :disabled="saving" class="inline-flex items-center justify-center min-h-[44px] px-5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg transition-all disabled:opacity-50">
                    <i class="fas text-xs me-2" :class="saving ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                    <span x-text="saving ? 'جاري الحفظ...' : 'حفظ التغييرات'"></span>
                </button>
            </div>
        </div>
    </div>
</form>

{{-- Email Test Section (Only for email group) --}}
@if($group === 'email')
<div class="mt-6 relative overflow-hidden rounded-2xl border border-blue-200/60 shadow-sm bg-blue-50">
    <div class="p-4 sm:p-5 border-b border-blue-200/70 flex items-center gap-3">
        <div class="w-10 h-10 rounded-lg bg-blue-500 flex items-center justify-center shrink-0">
            <i class="fas fa-vial text-white text-xs"></i>
        </div>
        <div>
            <h3 class="font-bold text-blue-900 text-sm sm:text-base">اختبار إعدادات البريد</h3>
        </div>
    </div>
    <form action="{{ route('admin.settings.test-email') }}" method="POST" class="p-4 sm:p-5" @submit.prevent="testEmail($event.target)">
        @csrf
        <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
            <input type="email" name="email" required placeholder="example@domain.com" value="{{ auth()->user()->email }}" dir="ltr" class="flex-1 px-3 sm:px-4 py-3 min-h-[44px] text-xs sm:text-sm border-2 border-blue-200 rounded-xl bg-white focus:border-blue-500 outline-none">
            <button type="submit" class="inline-flex items-center justify-center min-h-[44px] px-5 bg-blue-600 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all hover:bg-blue-700">
                <i class="fas fa-paper-plane text-xs me-2"></i> إرسال
            </button>
        </div>
    </form>
</div>
@endif