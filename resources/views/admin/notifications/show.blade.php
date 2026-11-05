@extends('layouts.app')

@section('title', 'تفاصيل الإشعار: ' . $bulkNotification->title)

@section('content')
<div class="min-h-screen bg-slate-50/70">
    <div class="max-w-6xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER — Hero
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>

            <div class="relative flex items-start justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-bullhorn text-white text-lg sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <a href="{{ route('admin.notifications.index') }}"
                           class="inline-flex items-center gap-1 text-[10px] sm:text-xs text-indigo-300 hover:text-indigo-200 mb-1">
                            <i class="fas fa-arrow-right text-[9px]"></i>
                            <span>العودة للإشعارات</span>
                        </a>
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            {{ $bulkNotification->title }}
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                            <i class="fas fa-clock text-[9px]"></i>
                            أُنشئ {{ $bulkNotification->created_at->diffForHumans() }}
                            بواسطة {{ $bulkNotification->creator?->first_name ?? 'النظام' }} {{ $bulkNotification->creator?->last_name ?? '' }}
                        </p>
                    </div>
                </div>

                {{-- Status Badge --}}
                <div class="shrink-0">
                    @php
                        $statusStyles = match($bulkNotification->status) {
                            'draft'     => ['bg-amber-500/20 text-amber-200 border-amber-400/40',   'fa-pen',           'مسودة'],
                            'scheduled' => ['bg-sky-500/20 text-sky-200 border-sky-400/40',         'fa-calendar',      'مجدول'],
                            'sending'   => ['bg-indigo-500/20 text-indigo-200 border-indigo-400/40','fa-spinner fa-spin','قيد الإرسال'],
                            'sent'      => ['bg-emerald-500/20 text-emerald-200 border-emerald-400/40','fa-check-double', 'مُرسل'],
                            'cancelled' => ['bg-rose-500/20 text-rose-200 border-rose-400/40',      'fa-ban',           'ملغي'],
                            default     => ['bg-slate-500/20 text-slate-200 border-slate-400/40',   'fa-circle',        $bulkNotification->status],
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border backdrop-blur-sm text-xs font-bold {{ $statusStyles[0] }}">
                        <i class="fas {{ $statusStyles[1] }} text-[10px]"></i>
                        <span>{{ $statusStyles[2] }}</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             FLASH MESSAGES
        ═══════════════════════════════════════════════════════════════ --}}
        @if(session('success'))
        <div class="rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                <i class="fas fa-check text-white text-sm"></i>
            </div>
            <p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p>
        </div>
        @endif

        @if(session('error'))
        <div class="rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                <i class="fas fa-times text-white text-sm"></i>
            </div>
            <p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             STATS CARDS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            {{-- Sent --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-md shadow-emerald-500/30">
                        <i class="fas fa-paper-plane text-white text-xs"></i>
                    </div>
                </div>
                <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($deliveryStats['sent']) }}</p>
                <p class="text-[11px] text-slate-500 font-bold mt-0.5">تم الإرسال</p>
            </div>

            {{-- Read --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center shadow-md shadow-sky-500/30">
                        <i class="fas fa-eye text-white text-xs"></i>
                    </div>
                </div>
                <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($deliveryStats['read']) }}</p>
                <p class="text-[11px] text-slate-500 font-bold mt-0.5">تم القراءة</p>
            </div>

            {{-- Read Rate --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 flex items-center justify-center shadow-md shadow-violet-500/30">
                        <i class="fas fa-percentage text-white text-xs"></i>
                    </div>
                </div>
                <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ $deliveryStats['read_rate'] }}%</p>
                <p class="text-[11px] text-slate-500 font-bold mt-0.5">معدل القراءة</p>
            </div>

            {{-- Failed --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 flex items-center justify-center shadow-md shadow-rose-500/30">
                        <i class="fas fa-exclamation-triangle text-white text-xs"></i>
                    </div>
                </div>
                <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($deliveryStats['failed']) }}</p>
                <p class="text-[11px] text-slate-500 font-bold mt-0.5">فشل</p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             CONTENT + ACTIONS GRID
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- ═══ Left: Content Details ═══ --}}
            <div class="lg:col-span-2 space-y-4">

                {{-- Notification Content --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-md">
                            <i class="fas fa-envelope-open-text text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm">محتوى الإشعار</h2>
                    </div>

                    <div class="p-5 space-y-4">
                        {{-- Image --}}
                        @if($bulkNotification->image_url)
                        <div class="rounded-xl overflow-hidden ring-1 ring-slate-200">
                            <img src="{{ $bulkNotification->image_url }}"
                                 alt="{{ $bulkNotification->title }}"
                                 class="w-full h-48 object-cover">
                        </div>
                        @endif

                        <div>
                            <p class="text-[11px] text-slate-500 font-bold mb-1">العنوان</p>
                            <p class="font-bold text-slate-900 text-base">{{ $bulkNotification->title }}</p>
                        </div>

                        <div>
                            <p class="text-[11px] text-slate-500 font-bold mb-1">النص</p>
                            <div class="prose prose-sm max-w-none text-slate-700 text-sm leading-relaxed">
                                {!! nl2br(e($bulkNotification->body)) !!}
                            </div>
                        </div>

                        @if($bulkNotification->action_url)
                        <div>
                            <p class="text-[11px] text-slate-500 font-bold mb-1">الزر التفاعلي</p>
                            <div class="flex items-center gap-2 p-2.5 bg-indigo-50 border border-indigo-200/60 rounded-lg">
                                <i class="fas fa-link text-indigo-600 text-xs"></i>
                                <span class="font-bold text-indigo-900 text-xs">{{ $bulkNotification->action_text ?? 'عرض' }}</span>
                                <span class="text-[10px] text-indigo-600/70 font-mono truncate flex-1">{{ $bulkNotification->action_url }}</span>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Target & Channels --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-md">
                            <i class="fas fa-users text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm">الجمهور والقنوات</h2>
                    </div>

                    <div class="p-5 space-y-4">
                        {{-- Audience --}}
                        <div>
                            <p class="text-[11px] text-slate-500 font-bold mb-2">الجمهور المستهدف</p>
                            @php
                                $audienceLabels = [
                                    'all_customers'    => ['كل العملاء', 'fa-users', 'from-sky-500 to-blue-600'],
                                    'active_customers' => ['العملاء النشطون', 'fa-user-check', 'from-emerald-500 to-teal-600'],
                                    'all_branches'     => ['كل الفروع', 'fa-store', 'from-amber-500 to-orange-600'],
                                    'all_users'        => ['كل المستخدمين', 'fa-users-cog', 'from-indigo-500 to-purple-600'],
                                    'specific_segment' => ['فئة محددة', 'fa-tag', 'from-violet-500 to-purple-600'],
                                    'specific_users'   => ['مستخدمون محددون', 'fa-user-friends', 'from-rose-500 to-red-600'],
                                ];
                                $current = $audienceLabels[$bulkNotification->target_audience] ?? ['—', 'fa-circle', 'from-slate-500 to-slate-600'];
                            @endphp
                            <div class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200">
                                <div class="w-7 h-7 rounded-md bg-gradient-to-br {{ $current[2] }} flex items-center justify-center">
                                    <i class="fas {{ $current[1] }} text-white text-[10px]"></i>
                                </div>
                                <span class="font-bold text-slate-800 text-sm">{{ $current[0] }}</span>
                            </div>

                            @if($bulkNotification->target_audience === 'specific_segment' && isset($bulkNotification->target_data['segment']))
                            <p class="text-xs text-slate-600 mt-2">
                                <i class="fas fa-arrow-left text-slate-400 text-[9px] me-1"></i>
                                الفئة: <strong>{{ $bulkNotification->target_data['segment'] }}</strong>
                            </p>
                            @endif

                            @if($bulkNotification->target_audience === 'specific_users' && isset($bulkNotification->target_data['user_ids']))
                            <p class="text-xs text-slate-600 mt-2">
                                <i class="fas fa-arrow-left text-slate-400 text-[9px] me-1"></i>
                                عدد المستخدمين المحددين: <strong>{{ count($bulkNotification->target_data['user_ids']) }}</strong>
                            </p>
                            @endif
                        </div>

                        {{-- Channels --}}
                        <div>
                            <p class="text-[11px] text-slate-500 font-bold mb-2">قنوات الإرسال</p>
                            <div class="flex flex-wrap gap-2">
                                @php
                                    $channelMeta = [
                                        'in_app' => ['داخل المنصة', 'fa-bell',      'from-indigo-500 to-purple-600'],
                                        'email'  => ['البريد',       'fa-envelope',  'from-sky-500 to-blue-600'],
                                        'sms'    => ['SMS',          'fa-sms',       'from-amber-500 to-orange-600'],
                                        'push'   => ['Push',         'fa-mobile-alt','from-violet-500 to-purple-600'],
                                    ];
                                @endphp
                                @foreach((array) $bulkNotification->channels as $ch)
                                    @if(isset($channelMeta[$ch]))
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-800">
                                            <span class="w-6 h-6 rounded-md bg-gradient-to-br {{ $channelMeta[$ch][2] }} flex items-center justify-center">
                                                <i class="fas {{ $channelMeta[$ch][1] }} text-white text-[9px]"></i>
                                            </span>
                                            {{ $channelMeta[$ch][0] }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        {{-- Timing --}}
                        @if($bulkNotification->scheduled_at)
                        <div class="pt-3 border-t border-slate-100">
                            <p class="text-[11px] text-slate-500 font-bold mb-1">موعد الإرسال المجدول</p>
                            <p class="text-sm text-slate-800 font-bold">
                                <i class="far fa-calendar-alt text-indigo-500 text-xs me-1"></i>
                                {{ \Carbon\Carbon::parse($bulkNotification->scheduled_at)->translatedFormat('d F Y - H:i') }}
                            </p>
                        </div>
                        @endif

                        @if($bulkNotification->sent_at)
                        <div class="pt-3 border-t border-slate-100">
                            <p class="text-[11px] text-slate-500 font-bold mb-1">تاريخ الإرسال الفعلي</p>
                            <p class="text-sm text-emerald-700 font-bold">
                                <i class="fas fa-check-circle text-emerald-500 text-xs me-1"></i>
                                {{ \Carbon\Carbon::parse($bulkNotification->sent_at)->translatedFormat('d F Y - H:i') }}
                            </p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ═══ Right: Actions Sidebar ═══ --}}
            <div class="lg:col-span-1 space-y-4">

                {{-- Actions --}}
                <div class="bg-white rounded-2xl border-2 border-indigo-200/60 shadow-lg shadow-indigo-500/10 overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-indigo-50 via-white to-indigo-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-md">
                            <i class="fas fa-bolt text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm">الإجراءات</h2>
                    </div>

                    <div class="p-4 space-y-2">

                        {{-- Send Now --}}
                        @if(in_array($bulkNotification->status, ['draft', 'scheduled']))
                        <form action="{{ route('admin.notifications.send', $bulkNotification) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('إرسال هذا الإشعار الآن؟')"
                                    class="w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-4 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-95 transition-all">
                                <i class="fas fa-paper-plane text-xs"></i>
                                <span>إرسال الآن</span>
                            </button>
                        </form>
                        @endif

                        {{-- Cancel Schedule --}}
                        @if($bulkNotification->status === 'scheduled')
                        <form action="{{ route('admin.notifications.cancel', $bulkNotification) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('إلغاء جدولة الإشعار؟')"
                                    class="w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-4 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-95 transition-all">
                                <i class="fas fa-calendar-times text-xs"></i>
                                <span>إلغاء الجدولة</span>
                            </button>
                        </form>
                        @endif

                        {{-- Delete --}}
                        @if($bulkNotification->status !== 'sending')
                        <form action="{{ route('admin.notifications.destroy', $bulkNotification) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    onclick="return confirm('حذف هذا الإشعار نهائياً؟')"
                                    class="w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-4 bg-white hover:bg-rose-50 border-2 border-slate-200 hover:border-rose-300 text-rose-600 hover:text-rose-700 font-bold text-sm rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-trash text-xs"></i>
                                <span>حذف الإشعار</span>
                            </button>
                        </form>
                        @endif

                        <a href="{{ route('admin.notifications.index') }}"
                           class="w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-4 bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 text-slate-700 font-bold text-sm rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-arrow-right text-xs"></i>
                            <span>العودة للقائمة</span>
                        </a>
                    </div>
                </div>

                {{-- Metadata --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 flex items-center justify-center shadow-md">
                            <i class="fas fa-info-circle text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm">معلومات</h2>
                    </div>

                    <div class="p-4 space-y-3 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 font-bold">رقم الإشعار</span>
                            <span class="font-mono font-bold text-slate-900">#{{ $bulkNotification->id }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 font-bold">المنشئ</span>
                            <span class="font-bold text-slate-800 truncate max-w-[60%] text-end">
                                {{ $bulkNotification->creator?->first_name ?? 'النظام' }} {{ $bulkNotification->creator?->last_name ?? '' }}
                            </span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 font-bold">تاريخ الإنشاء</span>
                            <span class="font-bold text-slate-800 text-end">
                                {{ $bulkNotification->created_at->format('d/m/Y H:i') }}
                            </span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 font-bold">الحالة</span>
                            <span class="font-bold text-slate-800">{{ $statusStyles[2] }}</span>
                        </div>
                        <div class="flex justify-between gap-2 pt-2 border-t border-slate-100">
                            <span class="text-slate-500 font-bold">إجمالي المستلمين</span>
                            <span class="font-bold text-indigo-600 tabular-nums">{{ number_format($bulkNotification->total_recipients ?? 0) }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             SAMPLE NOTIFICATIONS SENT
        ═══════════════════════════════════════════════════════════════ --}}
        @if($sampleNotifications->count() > 0)
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 flex items-center justify-center shadow-md">
                        <i class="fas fa-list text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm">عينة من الإشعارات المُرسلة (آخر 20)</h2>
                </div>
                <span class="text-[11px] text-slate-500 font-bold">{{ $sampleNotifications->count() }} سجل</span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($sampleNotifications as $sample)
                <div class="p-3 flex items-center justify-between gap-3 hover:bg-slate-50/50">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center shrink-0">
                            <i class="fas fa-user text-slate-500 text-[10px]"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">User #{{ $sample->notifiable_id }}</p>
                            <p class="text-[10px] text-slate-500">{{ \Carbon\Carbon::parse($sample->created_at)->diffForHumans() }}</p>
                        </div>
                    </div>
                    <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                        {{ $sample->read_at ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        <i class="fas {{ $sample->read_at ? 'fa-check-double' : 'fa-clock' }} text-[8px]"></i>
                        {{ $sample->read_at ? 'مقروء' : 'غير مقروء' }}
                    </span>
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </div>
</div>
@endsection