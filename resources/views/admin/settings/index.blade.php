@extends('layouts.app')
@section('title', 'الإعدادات')
@section('page-title', 'إعدادات المنصة')

@section('content')
<div class="bg-slate-50/70 min-h-screen" x-data="settingsPage()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-cog text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 tracking-tight truncate">
                        إعدادات المنصة
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-1.5">
                        <i class="fas fa-info-circle text-indigo-500 text-[10px]"></i>
                        <span>تحكم كامل في جميع إعدادات المنصة من مكان واحد</span>
                    </p>
                </div>
            </div>

            <a href="{{ route('admin.settings.audit-log') }}"
               class="group shrink-0 inline-flex items-center gap-2
                      min-h-[44px] px-4 sm:px-5
                      bg-white hover:bg-slate-50
                      border border-slate-200/70 hover:border-slate-300
                      text-slate-700
                      font-bold text-xs sm:text-sm
                      rounded-xl
                      shadow-sm hover:shadow-md hover:-translate-y-0.5
                      transition-all duration-300">
                <i class="fas fa-history text-indigo-500 text-xs
                          group-hover:rotate-[-90deg] transition-transform duration-300"></i>
                <span>سجل التغييرات</span>
            </a>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-emerald-900 text-xs sm:text-sm mb-0.5">تم بنجاح</p>
                    <p class="text-[11px] sm:text-xs text-emerald-800">{{ session('success') }}</p>
                </div>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-rose-900 text-xs sm:text-sm mb-0.5">حدث خطأ</p>
                    <p class="text-[11px] sm:text-xs text-rose-800">{{ session('error') }}</p>
                </div>
            </div>
        </div>
        @endif

        @if(session('warning'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-amber-50 to-orange-50
                    border border-amber-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-amber-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500
                            shadow-md shadow-amber-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-amber-900 text-xs sm:text-sm mb-0.5">تنبيه</p>
                    <p class="text-[11px] sm:text-xs text-amber-800">{{ session('warning') }}</p>
                </div>
            </div>
        </div>
        @endif

        {{-- Tabs --}}
        @include('admin.settings.partials.tabs')

        {{-- Settings Form --}}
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
              x-on:submit="onSubmit">
            @csrf
            @method('PUT')

            {{-- Group Header --}}
            <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                        shadow-xl shadow-indigo-950/10
                        p-5 sm:p-6">

                <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.03]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

                <div class="relative flex items-center gap-3 sm:gap-4">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl
                                    bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas {{ $groupIcon }} text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            {{ $groupName }}
                        </h2>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            @php
                                $totalFields = collect($sections)->sum(fn($s) => count($s['fields'] ?? []));
                            @endphp
                            <span class="tabular-nums">
                                <i class="fas fa-sliders-h text-[9px] me-1"></i>
                                {{ $totalFields }} إعداد
                            </span>
                            @if(count($sections) > 1)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums">
                                <i class="fas fa-layer-group text-[9px] me-1"></i>
                                {{ count($sections) }} أقسام
                            </span>
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            @if(empty($sections))
                {{-- Fallback --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                        @foreach($settings as $key => $value)
                            @include('admin.settings.partials.field', [
                                'key'      => $key,
                                'value'    => $value,
                                'fieldCfg' => ['label' => ucwords(str_replace('_', ' ', $key)), 'type' => null],
                            ])
                        @endforeach
                    </div>
                </div>
            @else
                @foreach($sections as $sectionKey => $section)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

                    {{-- Section Header (Clickable) --}}
                    <button type="button"
                            @click="toggleSection('{{ $sectionKey }}')"
                            class="group w-full
                                   p-4 sm:p-5
                                   bg-gradient-to-l from-slate-50 via-white to-slate-50
                                   border-b border-slate-100
                                   flex items-center justify-between gap-3
                                   hover:bg-slate-50
                                   transition-colors duration-200">

                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 sm:w-11 sm:h-11
                                        rounded-xl
                                        bg-gradient-to-br from-indigo-500 to-purple-600
                                        shadow-md shadow-indigo-500/30
                                        flex items-center justify-center shrink-0">
                                <i class="fas {{ $section['icon'] ?? 'fa-cog' }} text-white text-sm"></i>
                            </div>
                            <div class="text-start min-w-0">
                                <h3 class="font-bold text-slate-900 text-xs sm:text-sm md:text-base truncate tracking-tight">
                                    {{ $section['name'] }}
                                </h3>
                                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                                    <i class="fas fa-sliders-h text-[9px] me-1"></i>
                                    {{ count($section['fields'] ?? []) }} حقل
                                </p>
                            </div>
                        </div>

                        <div class="shrink-0">
                            <span class="inline-flex items-center justify-center w-8 h-8
                                         rounded-lg bg-slate-100 group-hover:bg-slate-200
                                         transition-colors duration-200">
                                <i class="fas fa-chevron-down text-slate-500 text-xs
                                          transition-transform duration-300"
                                   :class="collapsed['{{ $sectionKey }}'] ? 'rotate-180' : ''"></i>
                            </span>
                        </div>
                    </button>

                    {{-- Section Body --}}
                    <div x-show="!collapsed['{{ $sectionKey }}']"
                         x-collapse
                         class="p-4 sm:p-5 md:p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                            @foreach($section['fields'] as $key => $fieldCfg)
                                @php $value = $settings[$key] ?? null; @endphp

                                @include('admin.settings.partials.field', [
                                    'key'      => $key,
                                    'value'    => $value,
                                    'fieldCfg' => $fieldCfg,
                                ])
                            @endforeach
                        </div>
                    </div>
                </div>
                @endforeach
            @endif

            {{-- Sticky Save Bar --}}
            <div class="sticky bottom-4 z-40
                        bg-white/95 backdrop-blur-md
                        rounded-2xl
                        border-2 border-indigo-100
                        shadow-2xl shadow-indigo-500/10
                        p-3.5 sm:p-4">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">

                    {{-- Info --}}
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg
                                    bg-gradient-to-br from-amber-400 to-orange-500
                                    shadow-md shadow-amber-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-shield-alt text-white text-xs"></i>
                        </div>
                        <p class="text-[10px] sm:text-xs text-slate-600 leading-snug">
                            كل تعديل يُسجَّل في
                            <a href="{{ route('admin.settings.audit-log') }}"
                               class="text-indigo-600 font-bold hover:underline">سجل التغييرات</a>
                        </p>
                    </div>

                    {{-- Actions --}}
                    <div class="flex gap-2 shrink-0">
                        <a href="{{ route('admin.settings.index', $group) }}"
                           class="group inline-flex items-center justify-center gap-2
                                  min-h-[44px] px-4 sm:px-5
                                  bg-slate-100 hover:bg-slate-200
                                  text-slate-700
                                  font-bold text-xs sm:text-sm
                                  rounded-xl
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-redo text-xs
                                      group-hover:rotate-180 transition-transform duration-500"></i>
                            <span>إعادة تعيين</span>
                        </a>

                        <button type="submit"
                                :disabled="saving"
                                class="group inline-flex items-center justify-center gap-2
                                       min-h-[44px] px-5 sm:px-7
                                       bg-gradient-to-l from-indigo-600 to-purple-600
                                       hover:from-indigo-700 hover:to-purple-700
                                       disabled:opacity-50 disabled:cursor-not-allowed
                                       text-white
                                       font-bold text-xs sm:text-sm
                                       rounded-xl
                                       shadow-lg shadow-indigo-500/30
                                       hover:shadow-xl
                                       hover:-translate-y-0.5
                                       active:scale-[0.98]
                                       transition-all duration-300">
                            <i class="fas text-xs"
                               :class="saving ? 'fa-spinner fa-spin' : 'fa-save group-hover:scale-110 transition-transform duration-300'"></i>
                            <span x-text="saving ? 'جاري الحفظ...' : 'حفظ التغييرات'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </form>

        {{-- Email Test (Email Group Only) --}}
        @if($group === 'email')
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-l from-blue-50 via-indigo-50 to-blue-50
                    border border-blue-200/60
                    shadow-sm">

            <div class="p-4 sm:p-5 border-b border-blue-200/70 flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg
                            bg-gradient-to-br from-blue-500 to-indigo-600
                            shadow-md shadow-blue-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-vial text-white text-xs"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-blue-900 text-sm sm:text-base tracking-tight">
                        اختبار إعدادات البريد
                    </h3>
                    <p class="text-[10px] sm:text-[11px] text-blue-700 mt-0.5">
                        أرسل بريداً تجريبياً للتأكد من صحة الإعدادات
                    </p>
                </div>
            </div>

            <form action="{{ route('admin.settings.test-email') }}" method="POST" class="p-4 sm:p-5">
                @csrf

                <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                    <div class="flex-1 relative">
                        <input type="email"
                               name="email"
                               required
                               placeholder="example@domain.com"
                               value="{{ auth()->user()->email }}"
                               dir="ltr"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[44px]
                                      text-xs sm:text-sm tabular-nums text-end
                                      border-2 border-blue-200 rounded-xl
                                      bg-white
                                      focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20
                                      outline-none transition-all duration-200">
                        <i class="fas fa-envelope absolute end-3 top-1/2 -translate-y-1/2 text-blue-400 text-xs pointer-events-none"></i>
                    </div>

                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   min-h-[44px] px-5 sm:px-6
                                   bg-gradient-to-l from-blue-600 to-indigo-600
                                   hover:from-blue-700 hover:to-indigo-700
                                   text-white font-bold text-xs sm:text-sm rounded-xl
                                   shadow-md shadow-blue-500/30 hover:shadow-lg
                                   hover:-translate-y-0.5 active:scale-95
                                   transition-all duration-300 shrink-0">
                        <i class="fas fa-paper-plane text-xs
                                  group-hover:scale-110 transition-transform duration-300"></i>
                        <span>إرسال</span>
                    </button>
                </div>

                <p class="text-[10px] sm:text-[11px] text-blue-700 mt-3 flex items-start gap-1.5">
                    <i class="fas fa-info-circle text-[10px] mt-0.5"></i>
                    <span>سيتم إرسال بريد تجريبي للتأكد من صحة إعدادات SMTP</span>
                </p>
            </form>
        </div>
        @endif

        {{-- Recent Audit Log --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">

                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-history text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            آخر التغييرات
                        </h3>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            أحدث 10 تعديلات على الإعدادات
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.settings.audit-log') }}"
                   class="group shrink-0 inline-flex items-center gap-1.5
                          min-h-[36px] px-2 -mx-2
                          text-[11px] sm:text-xs font-bold
                          text-indigo-600 hover:text-indigo-700
                          transition-colors">
                    <span>عرض الكل</span>
                    <i class="fas fa-arrow-left text-[10px]
                              group-hover:-translate-x-1 transition-transform duration-300"></i>
                </a>
            </div>

            @if($auditLogs->isEmpty())
            <div class="p-8 sm:p-12 text-center">
                <div class="w-14 h-14 mx-auto mb-3
                            bg-gradient-to-br from-slate-100 to-slate-200
                            rounded-2xl ring-1 ring-slate-200/50
                            flex items-center justify-center">
                    <i class="fas fa-inbox text-slate-400 text-xl"></i>
                </div>
                <p class="text-slate-700 font-semibold text-sm">لا توجد تغييرات بعد</p>
                <p class="text-slate-500 text-xs mt-1">ستظهر هنا بعد أول تعديل</p>
            </div>
            @else

            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">المفتاح</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">القيمة القديمة</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">القيمة الجديدة</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">بواسطة</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($auditLogs as $log)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-4 py-3">
                                <code class="text-[10px] bg-slate-100 border border-slate-200/70 text-slate-700 px-2 py-1 rounded-md font-mono">
                                    {{ $log->setting_key }}
                                </code>
                            </td>
                            <td class="px-4 py-3">
                                @if($log->old_value)
                                <span class="text-[11px] text-rose-700 font-mono">
                                    {{ \Illuminate\Support\Str::limit($log->old_value, 40) }}
                                </span>
                                @else
                                <span class="text-[10px] text-slate-400 italic">— فارغ —</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[11px] text-emerald-700 font-mono">
                                    {{ \Illuminate\Support\Str::limit($log->new_value, 40) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 min-w-0">
                                    <img src="{{ $log->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=N' }}"
                                         alt=""
                                         class="w-6 h-6 rounded-full object-cover ring-1 ring-slate-200/50 shrink-0">
                                    <span class="text-xs text-slate-700 font-medium truncate">
                                        {{ $log->user?->full_name ?? 'نظام' }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[10px] text-slate-500 whitespace-nowrap tabular-nums">
                                    <i class="far fa-clock text-[9px] me-0.5"></i>
                                    {{ $log->created_at->diffForHumans() }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($auditLogs as $log)
                <div class="p-3.5 sm:p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <code class="text-[10px] bg-slate-100 border border-slate-200/70 text-slate-700 px-2 py-0.5 rounded-md font-mono truncate max-w-[60%]">
                            {{ $log->setting_key }}
                        </code>
                        <span class="text-[10px] text-slate-500 tabular-nums shrink-0">
                            {{ $log->created_at->diffForHumans() }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[10px] font-mono">
                        @if($log->old_value)
                        <div class="rounded-md bg-rose-50/70 border border-rose-100 p-1.5 text-rose-700 truncate">
                            {{ \Illuminate\Support\Str::limit($log->old_value, 20) }}
                        </div>
                        @endif
                        <div class="rounded-md bg-emerald-50/70 border border-emerald-100 p-1.5 text-emerald-700 truncate">
                            {{ \Illuminate\Support\Str::limit($log->new_value, 20) }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <img src="{{ $log->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=N' }}"
                             alt=""
                             class="w-5 h-5 rounded-full object-cover">
                        <span class="text-[10px] text-slate-600">{{ $log->user?->full_name ?? 'نظام' }}</span>
                    </div>
                </div>
                @endforeach
            </div>

            @endif
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function settingsPage() {
    return {
        saving: false,
        collapsed: {},

        init() {
            @if(!empty($sections))
            @foreach($sections as $sectionKey => $section)
            this.collapsed['{{ $sectionKey }}'] = false;
            @endforeach
            @endif

            this.loadCollapsedState();
        },

        toggleSection(key) {
            this.collapsed[key] = !this.collapsed[key];
            this.saveCollapsedState();
        },

        saveCollapsedState() {
            try {
                localStorage.setItem('settings_collapsed', JSON.stringify(this.collapsed));
            } catch (e) {}
        },

        loadCollapsedState() {
            try {
                const saved = localStorage.getItem('settings_collapsed');
                if (saved) {
                    const parsed = JSON.parse(saved);
                    Object.assign(this.collapsed, parsed);
                }
            } catch (e) {}
        },

        onSubmit(e) {
            this.saving = true;
            Alpine.store('app')?.start?.();

            try {
                localStorage.removeItem('settings_collapsed');
            } catch (e) {}
        },
    };
}
</script>
@endpush