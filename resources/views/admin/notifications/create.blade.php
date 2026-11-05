@extends('layouts.app')

@section('title', 'إشعار جماعي جديد')
@section('page-title', 'إنشاء إشعار جماعي')

@section('content')
<div x-data="bulkNotificationForm()" x-init="init()"
     class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center justify-between gap-3 sm:gap-4 flex-wrap">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas fa-bullhorn text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            إشعار جماعي جديد
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                            أرسل إشعارات لجميع المستخدمين أو فئات محددة
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.notifications.index') }}"
                   class="group shrink-0 inline-flex items-center gap-2
                          min-h-[44px] px-4 sm:px-5
                          bg-white/10 hover:bg-white/20 backdrop-blur-sm
                          border border-white/20 hover:border-white/30
                          text-white font-bold text-xs sm:text-sm
                          rounded-xl
                          hover:-translate-y-0.5 active:scale-95
                          transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs
                              group-hover:translate-x-1 transition-transform duration-300"></i>
                    <span>القائمة</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             VALIDATION BANNER
        ═══════════════════════════════════════════════════════════════ --}}
        @if($errors->any())
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-rose-900 text-xs sm:text-sm mb-1.5">
                        يوجد {{ $errors->count() }} خطأ
                    </p>
                    <ul class="space-y-1 text-[11px] sm:text-xs text-rose-800">
                        @foreach($errors->all() as $error)
                        <li class="flex items-start gap-2">
                            <span class="w-1 h-1 rounded-full bg-rose-500 mt-1.5 shrink-0"></span>
                            <span>{{ $error }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        <form action="{{ route('admin.notifications.store') }}" method="POST" class="space-y-4 sm:space-y-6">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5 md:gap-6">

                {{-- ═══ Main Form ═══ --}}
                <div class="lg:col-span-2 space-y-4 sm:space-y-6">

                    {{-- Content --}}
                    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                                p-4 sm:p-5 md:p-6">

                        <div class="flex items-center gap-2.5 mb-5">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                        shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-edit text-white text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                    محتوى الإشعار
                                </h2>
                                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                                    العنوان والنص
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            {{-- Title --}}
                            <div>
                                <label for="title" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                    <i class="fas fa-heading text-indigo-500 text-[10px] me-1"></i>
                                    العنوان <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="text"
                                           id="title"
                                           name="title"
                                           value="{{ old('title') }}"
                                           required
                                           maxlength="255"
                                           x-model="form.title"
                                           placeholder="مثال: عرض خاص بمناسبة العيد"
                                           class="w-full px-3 sm:px-4 py-3
                                                  min-h-[48px]
                                                  text-xs sm:text-sm
                                                  bg-slate-50 hover:bg-slate-100
                                                  border-2 border-slate-200
                                                  rounded-xl
                                                  text-slate-900 placeholder:text-slate-400
                                                  focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                                  outline-none transition-all duration-200
                                                  @error('title') border-rose-300 bg-rose-50 @enderror">
                                </div>
                                <div class="flex justify-between items-start gap-2 mt-1.5">
                                    @error('title')
                                    <p class="text-[10px] text-rose-600 flex items-center gap-1">
                                        <i class="fas fa-info-circle text-[9px]"></i>
                                        <span>{{ $message }}</span>
                                    </p>
                                    @else
                                    <p class="text-[10px] text-slate-400">يظهر كعنوان الإشعار</p>
                                    @enderror
                                    <span class="text-[10px] text-slate-400 tabular-nums shrink-0">
                                        <span x-text="form.title.length"></span>/255
                                    </span>
                                </div>
                            </div>

                            {{-- Body --}}
                            <div>
                                <label for="body" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                    <i class="fas fa-align-right text-indigo-500 text-[10px] me-1"></i>
                                    نص الإشعار <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="body"
                                          name="body"
                                          rows="4"
                                          required
                                          maxlength="5000"
                                          x-model="form.body"
                                          placeholder="اكتب نص الإشعار هنا..."
                                          class="w-full px-3 sm:px-4 py-3
                                                 text-xs sm:text-sm
                                                 bg-slate-50 hover:bg-slate-100
                                                 border-2 border-slate-200
                                                 rounded-xl
                                                 text-slate-900 placeholder:text-slate-400
                                                 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                                 outline-none resize-none transition-all duration-200
                                                 @error('body') border-rose-300 bg-rose-50 @enderror"></textarea>
                                <div class="flex justify-between items-start gap-2 mt-1.5">
                                    @error('body')
                                    <p class="text-[10px] text-rose-600 flex items-center gap-1">
                                        <i class="fas fa-info-circle text-[9px]"></i>
                                        <span>{{ $message }}</span>
                                    </p>
                                    @else
                                    <p class="text-[10px] text-slate-400">نص واضح ومباشر (يظهر كاملاً)</p>
                                    @enderror
                                    <span class="text-[10px] text-slate-400 tabular-nums shrink-0">
                                        <span x-text="form.body.length"></span>/5000
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Action Button --}}
                    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                                p-4 sm:p-5 md:p-6">
                        <div class="flex items-center gap-2.5 mb-5">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                        shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-link text-white text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                    زر الإجراء
                                </h2>
                                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                                    اختياري — رابط وصورة
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label for="action_url" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                    <i class="fas fa-external-link-alt text-emerald-500 text-[10px] me-1"></i>
                                    رابط الإجراء
                                </label>
                                <input type="url"
                                       id="action_url"
                                       name="action_url"
                                       value="{{ old('action_url') }}"
                                       placeholder="https://example.com/offers"
                                       dir="ltr"
                                       class="w-full px-3 sm:px-4 py-3
                                              min-h-[48px]
                                              text-xs sm:text-sm
                                              bg-slate-50 hover:bg-slate-100
                                              border-2 border-slate-200
                                              rounded-xl
                                              text-slate-900 placeholder:text-slate-400 text-end
                                              focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                              outline-none transition-all duration-200
                                              @error('action_url') border-rose-300 bg-rose-50 @enderror">
                                @error('action_url')
                                <p class="text-[10px] text-rose-500 mt-1.5">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="action_text" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                    <i class="fas fa-tag text-emerald-500 text-[10px] me-1"></i>
                                    نص الزر
                                </label>
                                <input type="text"
                                       id="action_text"
                                       name="action_text"
                                       value="{{ old('action_text', 'اعرف المزيد') }}"
                                       maxlength="50"
                                       placeholder="اعرف المزيد"
                                       class="w-full px-3 sm:px-4 py-3
                                              min-h-[48px]
                                              text-xs sm:text-sm
                                              bg-slate-50 hover:bg-slate-100
                                              border-2 border-slate-200
                                              rounded-xl
                                              text-slate-900 placeholder:text-slate-400
                                              focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                              outline-none transition-all duration-200
                                              @error('action_text') border-rose-300 bg-rose-50 @enderror">
                                @error('action_text')
                                <p class="text-[10px] text-rose-500 mt-1.5">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label for="image_url" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                    <i class="fas fa-image text-emerald-500 text-[10px] me-1"></i>
                                    رابط الصورة <span class="text-slate-400 font-normal">(اختياري)</span>
                                </label>
                                <input type="url"
                                       id="image_url"
                                       name="image_url"
                                       value="{{ old('image_url') }}"
                                       placeholder="https://example.com/banner.jpg"
                                       dir="ltr"
                                       class="w-full px-3 sm:px-4 py-3
                                              min-h-[48px]
                                              text-xs sm:text-sm
                                              bg-slate-50 hover:bg-slate-100
                                              border-2 border-slate-200
                                              rounded-xl
                                              text-slate-900 placeholder:text-slate-400 text-end
                                              focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                              outline-none transition-all duration-200">
                            </div>
                        </div>
                    </div>

                    {{-- Audience --}}
                    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                                p-4 sm:p-5 md:p-6">
                        <div class="flex items-center gap-2.5 mb-5">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500
                                        shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-users text-white text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                    الجمهور المستهدف
                                </h2>
                                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                                    من سيستقبل الإشعار
                                </p>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($audiences as $key => $label)
                            <label class="group flex items-center gap-3
                                          p-3.5 sm:p-4
                                          min-h-[52px]
                                          border-2 rounded-xl
                                          cursor-pointer
                                          transition-all duration-200
                                          hover:bg-slate-50"
                                   :class="form.audience === '{{ $key }}'
                                       ? 'border-indigo-500 bg-indigo-50 shadow-md shadow-indigo-500/10'
                                       : 'border-slate-200 hover:border-indigo-300'">
                                <input type="radio"
                                       name="target_audience"
                                       value="{{ $key }}"
                                       x-model="form.audience"
                                       @change="onAudienceChange"
                                       required
                                       class="peer sr-only">
                                <div class="relative shrink-0">
                                    <div class="w-5 h-5 rounded-full
                                                border-2 border-slate-300 bg-white
                                                flex items-center justify-center
                                                peer-checked:border-indigo-500
                                                group-hover:border-indigo-400
                                                transition-all duration-200">
                                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500
                                                     opacity-0 peer-checked:opacity-100
                                                     transition-opacity duration-200"></span>
                                    </div>
                                </div>
                                <span class="font-bold text-slate-900 text-xs sm:text-sm">{{ $label }}</span>
                            </label>
                            @endforeach

                            {{-- Specific Segment --}}
                            <div x-show="form.audience === 'specific_segment'"
                                 x-transition.opacity
                                 x-cloak
                                 class="ps-3 sm:ps-8 pt-2">
                                <label for="segment" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                    <i class="fas fa-layer-group text-amber-500 text-[10px] me-1"></i>
                                    الفئة <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <select name="target_data[segment]"
                                            id="segment"
                                            x-model="form.segment"
                                            class="w-full px-3 sm:px-4 py-3
                                                   min-h-[48px]
                                                   appearance-none
                                                   text-xs sm:text-sm
                                                   bg-slate-50 hover:bg-slate-100
                                                   border-2 border-slate-200
                                                   rounded-xl
                                                   text-slate-900
                                                   focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 focus:bg-white
                                                   outline-none transition-all duration-200">
                                        <option value="">اختر الفئة</option>
                                        @foreach($segments as $segment)
                                        <option value="{{ $segment }}">{{ $segment }}</option>
                                        @endforeach
                                    </select>
                                    <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                              text-slate-400 text-xs pointer-events-none"></i>
                                </div>
                            </div>

                            {{-- Specific Users --}}
                            <div x-show="form.audience === 'specific_users'"
                                 x-transition.opacity
                                 x-cloak
                                 class="ps-3 sm:ps-8 pt-2">
                                <label for="user_ids" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                    <i class="fas fa-id-badge text-amber-500 text-[10px] me-1"></i>
                                    معرفات المستخدمين (IDs) <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       id="user_ids"
                                       x-model="form.userIdsRaw"
                                       placeholder="1,2,3,4,5"
                                       dir="ltr"
                                       class="w-full px-3 sm:px-4 py-3
                                              min-h-[48px]
                                              text-xs sm:text-sm font-mono
                                              bg-slate-50 hover:bg-slate-100
                                              border-2 border-slate-200
                                              rounded-xl
                                              text-slate-900 placeholder:text-slate-400 text-end
                                              focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 focus:bg-white
                                              outline-none transition-all duration-200">
                                <p class="text-[10px] text-slate-500 mt-1.5 flex items-center gap-1">
                                    <i class="fas fa-info-circle text-[9px]"></i>
                                    اكتب المعرّفات مفصولة بفواصل
                                </p>

                                {{-- Hidden inputs generated --}}
                                <template x-for="(uid, idx) in form.userIds" :key="'uid-'+idx">
                                    <input type="hidden" name="target_data[user_ids][]" :value="uid">
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Channels --}}
                    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                                p-4 sm:p-5 md:p-6">
                        <div class="flex items-center gap-2.5 mb-5">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600
                                        shadow-md shadow-cyan-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-paper-plane text-white text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                    قنوات الإرسال <span class="text-rose-500">*</span>
                                </h2>
                                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                                    اختر قناة أو أكثر
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 sm:gap-3">
                            @foreach($channels as $key => $config)
                            <label class="group flex flex-col items-center gap-2
                                          p-3 sm:p-4
                                          min-h-[80px]
                                          border-2 rounded-xl
                                          cursor-pointer
                                          transition-all duration-200"
                                   :class="form.channels.includes('{{ $key }}')
                                       ? 'border-cyan-500 bg-cyan-50 shadow-md shadow-cyan-500/10'
                                       : 'border-slate-200 hover:border-cyan-300 hover:bg-slate-50'">
                                <input type="checkbox"
                                       name="channels[]"
                                       value="{{ $key }}"
                                       x-model="form.channels"
                                       class="sr-only">
                                <div class="w-9 h-9 rounded-lg
                                            flex items-center justify-center
                                            transition-all duration-200"
                                     :class="form.channels.includes('{{ $key }}')
                                         ? 'bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md shadow-cyan-500/30'
                                         : 'bg-slate-100 group-hover:bg-slate-200'">
                                    <i class="fas {{ $config['icon'] }} text-sm"
                                       :class="form.channels.includes('{{ $key }}') ? 'text-white' : 'text-slate-500'"></i>
                                </div>
                                <span class="text-[11px] sm:text-xs font-bold text-center"
                                      :class="form.channels.includes('{{ $key }}') ? 'text-cyan-900' : 'text-slate-700'">
                                    {{ $config['label'] }}
                                </span>
                            </label>
                            @endforeach
                        </div>

                        @error('channels')
                        <p class="text-[10px] text-rose-500 mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Scheduling --}}
                    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                                p-4 sm:p-5 md:p-6">
                        <div class="flex items-center gap-2.5 mb-5">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600
                                        shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-clock text-white text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                    التوقيت
                                </h2>
                                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                                    متى يُرسل الإشعار
                                </p>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <label class="group flex items-center gap-3
                                          p-3.5 sm:p-4
                                          min-h-[52px]
                                          border-2 rounded-xl
                                          cursor-pointer
                                          transition-all duration-200
                                          hover:bg-slate-50"
                                   :class="!form.scheduled_at
                                       ? 'border-violet-500 bg-violet-50 shadow-md shadow-violet-500/10'
                                       : 'border-slate-200 hover:border-violet-300'">
                                <input type="radio"
                                       :value="''"
                                       x-model="form.scheduled_at"
                                       class="peer sr-only">
                                <div class="w-5 h-5 rounded-full
                                            border-2 border-slate-300 bg-white
                                            flex items-center justify-center
                                            peer-checked:border-violet-500
                                            group-hover:border-violet-400 transition-all duration-200">
                                    <span class="w-2.5 h-2.5 rounded-full bg-violet-500
                                                 opacity-0 peer-checked:opacity-100
                                                 transition-opacity duration-200"></span>
                                </div>
                                <span class="font-bold text-slate-900 text-xs sm:text-sm">
                                    <i class="fas fa-bolt text-violet-500 text-[10px] me-1"></i>
                                    إرسال فوري (بعد الحفظ)
                                </span>
                            </label>

                            <label class="group flex items-center gap-3
                                          p-3.5 sm:p-4
                                          min-h-[52px]
                                          border-2 rounded-xl
                                          cursor-pointer
                                          transition-all duration-200
                                          hover:bg-slate-50"
                                   :class="form.scheduled_at
                                       ? 'border-violet-500 bg-violet-50 shadow-md shadow-violet-500/10'
                                       : 'border-slate-200 hover:border-violet-300'">
                                <input type="radio"
                                       :value="'custom'"
                                       x-model="form.scheduled_at"
                                       @change="if(form.scheduled_at) focusScheduleInput()"
                                       class="peer sr-only">
                                <div class="w-5 h-5 rounded-full
                                            border-2 border-slate-300 bg-white
                                            flex items-center justify-center
                                            peer-checked:border-violet-500
                                            group-hover:border-violet-400 transition-all duration-200">
                                    <span class="w-2.5 h-2.5 rounded-full bg-violet-500
                                                 opacity-0 peer-checked:opacity-100
                                                 transition-opacity duration-200"></span>
                                </div>
                                <span class="font-bold text-slate-900 text-xs sm:text-sm">
                                    <i class="fas fa-calendar-alt text-violet-500 text-[10px] me-1"></i>
                                    جدولة لاحقاً
                                </span>
                            </label>

                            <div x-show="form.scheduled_at === 'custom'"
                                 x-transition.opacity
                                 x-cloak
                                 class="ps-3 sm:ps-8 pt-2">
                                <label for="scheduled_at" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                    <i class="fas fa-hourglass-half text-violet-500 text-[10px] me-1"></i>
                                    وقت الإرسال <span class="text-rose-500">*</span>
                                </label>
                                <input type="datetime-local"
                                       id="scheduled_at"
                                       name="scheduled_at"
                                       x-ref="scheduleInput"
                                       :value="form.scheduledAtValue"
                                       @input="form.scheduledAtValue = $event.target.value"
                                       min="{{ now()->addMinutes(5)->format('Y-m-d\TH:i') }}"
                                       class="w-full px-3 sm:px-4 py-3
                                              min-h-[48px]
                                              text-xs sm:text-sm tabular-nums
                                              bg-slate-50 hover:bg-slate-100
                                              border-2 border-slate-200
                                              rounded-xl
                                              text-slate-900
                                              focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:bg-white
                                              outline-none transition-all duration-200">
                                @error('scheduled_at')
                                <p class="text-[10px] text-rose-500 mt-1.5">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ═══ Sidebar ═══ --}}
                <div class="lg:col-span-1 space-y-4 sm:space-y-6">

                    {{-- Recipients Preview --}}
                    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                                p-4 sm:p-5 md:p-6
                                lg:sticky lg:top-24">

                        <div class="flex items-center gap-2.5 mb-4">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                        shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-user-check text-white text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-900 text-sm tracking-tight">
                                    المستلمون المتوقعون
                                </h3>
                                <p class="text-[10px] text-slate-500 mt-0.5">تقدير مباشر</p>
                            </div>
                        </div>

                        <div class="relative overflow-hidden rounded-xl
                                    bg-gradient-to-br from-emerald-50 via-teal-50 to-emerald-50
                                    border border-emerald-200/60
                                    p-4 mb-3">
                            <div class="absolute -top-8 -end-8 w-24 h-24 bg-emerald-200/30 rounded-full blur-2xl"></div>

                            <div x-show="loadingPreview" class="relative text-center py-2">
                                <div class="w-8 h-8 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin mx-auto"></div>
                                <p class="text-[10px] text-emerald-700 mt-2">جاري الحساب...</p>
                            </div>

                            <div x-show="!loadingPreview" class="relative text-center">
                                <p class="text-3xl sm:text-4xl font-bold text-emerald-700 tabular-nums"
                                   x-text="formatNumber(recipientCount)"></p>
                                <p class="text-[10px] sm:text-[11px] text-emerald-700 mt-1 font-bold">
                                    مستخدم مطابق
                                </p>
                            </div>
                        </div>

                        <button type="button"
                                @click="previewRecipients()"
                                :disabled="loadingPreview"
                                class="group w-full
                                       inline-flex items-center justify-center gap-2
                                       min-h-[44px] px-4
                                       bg-slate-100 hover:bg-slate-200
                                       disabled:opacity-50 disabled:cursor-not-allowed
                                       text-slate-700 font-bold text-xs sm:text-sm
                                       rounded-xl
                                       active:scale-95
                                       transition-all duration-200">
                            <i class="fas fa-sync-alt text-xs
                                      group-hover:rotate-180 transition-transform duration-500"></i>
                            <span>تحديث</span>
                        </button>
                    </div>

                    {{-- Preview Notification --}}
                    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                                bg-gradient-to-br from-indigo-50 via-purple-50 to-indigo-50
                                border border-indigo-200/60 shadow-sm
                                p-4 sm:p-5 md:p-6">

                        <div class="flex items-center gap-2.5 mb-4">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                        shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-eye text-white text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-900 text-sm tracking-tight">
                                    معاينة الإشعار
                                </h3>
                                <p class="text-[10px] text-slate-500 mt-0.5">كما سيراه المستلم</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl border border-slate-200/70 p-4 shadow-sm">
                            <div class="flex items-start gap-3 mb-3">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-100 to-purple-100
                                            ring-1 ring-indigo-200/50
                                            flex items-center justify-center shrink-0">
                                    <i class="fas fa-bell text-indigo-600 text-sm"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-xs sm:text-sm text-slate-900 truncate"
                                       x-text="form.title || 'عنوان الإشعار'"></p>
                                    <p class="text-[10px] text-slate-500 mt-0.5">الآن</p>
                                </div>
                            </div>

                            <p class="text-[11px] sm:text-xs text-slate-700 line-clamp-3 leading-relaxed"
                               x-text="form.body || 'نص الإشعار سيظهر هنا...'"></p>

                            <button type="button"
                                    x-show="form.action_url"
                                    x-cloak
                                    class="mt-3 w-full py-2 px-3
                                           bg-gradient-to-l from-indigo-600 to-purple-600
                                           text-white
                                           rounded-lg
                                           text-[10px] sm:text-xs font-bold
                                           shadow-sm">
                                <span x-text="form.action_text || 'اعرف المزيد'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Submit --}}
                    <div class="bg-white rounded-2xl md:rounded-3xl
                                border-2 border-indigo-200
                                shadow-lg shadow-indigo-500/10
                                p-4 sm:p-5">

                        <button type="submit"
                                :disabled="saving"
                                class="group relative w-full
                                       py-4
                                       min-h-[52px]
                                       bg-gradient-to-l from-indigo-600 to-purple-600
                                       hover:from-indigo-700 hover:to-purple-700
                                       disabled:opacity-50 disabled:cursor-not-allowed
                                       text-white
                                       font-bold text-sm
                                       rounded-xl
                                       shadow-lg shadow-indigo-500/30
                                       hover:shadow-xl hover:shadow-indigo-500/40
                                       hover:-translate-y-0.5
                                       active:scale-[0.98]
                                       flex items-center justify-center gap-2
                                       transition-all duration-300">
                            <i class="fas text-xs"
                               :class="saving ? 'fa-spinner fa-spin' : 'fa-save group-hover:scale-110 transition-transform duration-300'"></i>
                            <span x-text="saving ? 'جاري الحفظ...' : 'حفظ الإشعار'"></span>
                        </button>

                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-3 text-center flex items-center justify-center gap-1.5">
                            <i class="fas fa-info-circle text-[10px] text-indigo-500"></i>
                            <span>سيُحفظ كمسودة أولاً — يمكنك إرساله لاحقاً</span>
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function bulkNotificationForm() {
    return {
        saving: false,
        loadingPreview: false,
        recipientCount: 0,

        form: {
            title: '{{ old('title') }}',
            body: '{{ old('body') }}',
            action_url: '{{ old('action_url') }}',
            action_text: '{{ old('action_text', 'اعرف المزيد') }}',
            audience: '{{ old('target_audience', 'all_customers') }}',
            segment: '{{ old('target_data.segment') }}',
            userIdsRaw: '',
            channels: @json(old('channels', ['in_app'])),
            scheduled_at: '{{ old('scheduled_at') ? 'custom' : '' }}',
            scheduledAtValue: '{{ old('scheduled_at') }}',
        },

        get userIds() {
            if (!this.form.userIdsRaw) return [];
            return this.form.userIdsRaw
                .split(',')
                .map(id => id.trim())
                .filter(id => /^\d+$/.test(id));
        },

        init() {
            this.$watch('form.audience', () => this.previewRecipients());
            this.$watch('form.segment', () => this.previewRecipients());
            this.$watch('form.userIdsRaw', () => {
                this.debouncePreview();
            });

            setTimeout(() => this.previewRecipients(), 500);
        },

        debouncePreview() {
            clearTimeout(this._previewTimer);
            this._previewTimer = setTimeout(() => this.previewRecipients(), 800);
        },

        onAudienceChange() {
            this.previewRecipients();
        },

        focusScheduleInput() {
            this.$nextTick(() => {
                this.$refs.scheduleInput?.focus();
            });
        },

        async previewRecipients() {
            this.loadingPreview = true;

            try {
                const response = await fetch('{{ route('admin.notifications.preview-recipients') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        target_audience: this.form.audience,
                        target_data: {
                            segment: this.form.segment,
                            user_ids: this.userIds,
                        },
                    }),
                });

                const data = await response.json();

                if (data.success) {
                    this.recipientCount = data.count;
                } else {
                    this.recipientCount = 0;
                }
            } catch (error) {
                console.error('Preview failed:', error);
                this.recipientCount = 0;
            } finally {
                this.loadingPreview = false;
            }
        },

        formatNumber(num) {
            return new Intl.NumberFormat('ar').format(num || 0);
        },
    };
}
</script>
@endpush