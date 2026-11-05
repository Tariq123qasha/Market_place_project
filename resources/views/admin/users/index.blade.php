@extends('layouts.app')
@section('title', 'إدارة المستخدمين')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8" x-data="usersIndex()">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-users-cog text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إدارة المستخدمين</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة كل الحسابات (عدا العملاء)</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.users.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i> إضافة مستخدم
                </a>
            </div>
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            @php
                $statColors = ['indigo', 'emerald', 'rose', 'amber'];
                $statIcons = ['fa-users', 'fa-user-check', 'fa-user-slash', 'fa-clock'];
                $statLabels = ['الإجمالي', 'نشط', 'موقوف', 'قيد المراجعة'];
                $statKeys = ['total', 'active', 'suspended', 'pending'];
            @endphp
            @foreach($statKeys as $index => $key)
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-{{ $statColors[$index] }}-100 flex items-center justify-center">
                        <i class="fas {{ $statIcons[$index] }} text-{{ $statColors[$index] }}-600 text-[10px]"></i>
                    </div>
                    <span class="text-[10px] text-slate-500 font-bold">{{ $statLabels[$index] }}</span>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($stats[$key] ?? 0) }}</p>
            </div>
            @endforeach
        </div>

        {{-- Filters --}}
        @include('admin.users.partials.filters')

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            @if($users->count() > 0)
            
            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المستخدم</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الكيانات</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">آخر دخول</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($users as $user)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $user->avatar_url }}" class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0" decoding="async" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->full_name) }}&background=6366f1&color=fff';">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.users.show', $user) }}" class="font-bold text-slate-900 hover:text-indigo-600 transition truncate block text-sm">{{ $user->full_name }}</a>
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5" dir="ltr">{{ $user->email ?? $user->phone ?? '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                @php
                                    $typeColors = [
                                        'super_admin' => 'rose',
                                        'admin' => 'orange',
                                        'support' => 'violet',
                                        'branch' => 'emerald',
                                        'delivery_agent' => 'amber',
                                    ];
                                    $color = $typeColors[$user->user_type] ?? 'slate';
                                @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $color }}-100 text-{{ $color }}-700 border border-{{ $color }}-200/60 text-[11px] font-bold rounded-full">
                                    {{ $user->user_type_label }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                @include('admin.users.partials.status-badge', ['status' => $user->status])
                            </td>
                            <td class="px-4 py-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($user->wallet)<span class="w-7 h-7 bg-emerald-50 rounded-lg flex items-center justify-center" title="محفظة"><i class="fas fa-wallet text-emerald-600 text-[10px]"></i></span>@endif
                                    @if($user->branch)<span class="w-7 h-7 bg-sky-50 rounded-lg flex items-center justify-center" title="فرع"><i class="fas fa-store text-sky-600 text-[10px]"></i></span>@endif
                                    @if($user->branch?->store)<span class="w-7 h-7 bg-pink-50 rounded-lg flex items-center justify-center" title="متجر"><i class="fas fa-shopping-bag text-pink-600 text-[10px]"></i></span>@endif
                                    @if($user->deliveryAgent)<span class="w-7 h-7 bg-amber-50 rounded-lg flex items-center justify-center" title="مندوب"><i class="fas fa-motorcycle text-amber-600 text-[10px]"></i></span>@endif
                                </div>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <p class="text-[11px] text-slate-600">{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'لم يسجل بعد' }}</p>
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="relative inline-block" @click.outside="openMenu = null">
                                    <button @click="openMenu = openMenu === {{ $user->id }} ? null : {{ $user->id }}"
                                            class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-500 transition-colors">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>

                                    <div x-show="openMenu === {{ $user->id }}" x-cloak x-transition
                                         class="absolute end-0 mt-1 w-48 bg-white rounded-xl shadow-xl border border-slate-200/70 overflow-hidden z-20">
                                        <a href="{{ route('admin.users.show', $user) }}" class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                                            <i class="fas fa-eye text-slate-400 w-4 text-center"></i> عرض
                                        </a>
                                        <a href="{{ route('admin.users.edit', $user) }}" class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                                            <i class="fas fa-edit text-slate-400 w-4 text-center"></i> تعديل
                                        </a>

                                        @if($user->status === 'active')
                                        <button @click="suspendUser({{ $user->id }}, '{{ $user->full_name }}'); openMenu = null"
                                                class="w-full text-start flex items-center gap-2 px-4 py-2.5 text-sm font-bold text-amber-700 hover:bg-amber-50 transition-colors">
                                            <i class="fas fa-pause w-4 text-center"></i> إيقاف مؤقت
                                        </button>
                                        @else
                                        <form method="POST" action="{{ route('admin.users.activate', $user) }}">
                                            @csrf
                                            <button type="submit" class="w-full text-start flex items-center gap-2 px-4 py-2.5 text-sm font-bold text-emerald-700 hover:bg-emerald-50 transition-colors">
                                                <i class="fas fa-play w-4 text-center"></i> تنشيط
                                            </button>
                                        </form>
                                        @endif

                                        <div class="border-t border-slate-100"></div>

                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('هل أنت متأكد من حذف {{ $user->full_name }}؟')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="w-full text-start flex items-center gap-2 px-4 py-2.5 text-sm font-bold text-rose-600 hover:bg-rose-50 transition-colors">
                                                <i class="fas fa-trash w-4 text-center"></i> حذف
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($users as $user)
                @php
                    $typeColors = ['super_admin' => 'rose', 'admin' => 'orange', 'support' => 'violet', 'branch' => 'emerald', 'delivery_agent' => 'amber'];
                    $color = $typeColors[$user->user_type] ?? 'slate';
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <img src="{{ $user->avatar_url }}" class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0" decoding="async" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->full_name) }}&background=6366f1&color=fff';">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.users.show', $user) }}" class="font-bold text-slate-900 text-sm truncate block">{{ $user->full_name }}</a>
                                <p class="text-[10px] text-slate-500 truncate mt-0.5" dir="ltr">{{ $user->email ?? $user->phone ?? '—' }}</p>
                            </div>
                        </div>
                        @include('admin.users.partials.status-badge', ['status' => $user->status])
                    </div>
                    
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 bg-{{ $color }}-100 text-{{ $color }}-700 rounded-md text-[10px] font-bold">{{ $user->user_type_label }}</span>
                        <div class="flex items-center gap-1">
                            @if($user->wallet)<span class="w-6 h-6 bg-emerald-50 rounded flex items-center justify-center" title="محفظة"><i class="fas fa-wallet text-emerald-600 text-[9px]"></i></span>@endif
                            @if($user->branch)<span class="w-6 h-6 bg-sky-50 rounded flex items-center justify-center" title="فرع"><i class="fas fa-store text-sky-600 text-[9px]"></i></span>@endif
                            @if($user->branch?->store)<span class="w-6 h-6 bg-pink-50 rounded flex items-center justify-center" title="متجر"><i class="fas fa-shopping-bag text-pink-600 text-[9px]"></i></span>@endif
                            @if($user->deliveryAgent)<span class="w-6 h-6 bg-amber-50 rounded flex items-center justify-center" title="مندوب"><i class="fas fa-motorcycle text-amber-600 text-[9px]"></i></span>@endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                        <p class="text-[10px] text-slate-500">آخر دخول: {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'لم يسجل بعد' }}</p>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.users.show', $user) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-sky-50 text-sky-700 font-bold text-xs rounded-xl active:scale-95 transition-all"><i class="fas fa-eye text-[10px]"></i> عرض</a>
                        <a href="{{ route('admin.users.edit', $user) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all"><i class="fas fa-edit text-[10px]"></i> تعديل</a>
                        @if($user->status === 'active')
                        <button @click="suspendUser({{ $user->id }}, '{{ $user->full_name }}')" class="inline-flex items-center justify-center w-11 h-11 bg-amber-50 text-amber-700 rounded-xl active:scale-95 transition-all"><i class="fas fa-pause text-xs"></i></button>
                        @else
                        <form method="POST" action="{{ route('admin.users.activate', $user) }}" class="inline-flex">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-emerald-50 text-emerald-700 rounded-xl active:scale-95 transition-all"><i class="fas fa-play text-xs"></i></button>
                        </form>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $users->links() }}
            </div>

            @else
            <div class="p-12 sm:p-20 text-center">
                <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-users text-slate-400 text-3xl"></i></div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">لا يوجد مستخدمون</h3>
                <p class="text-slate-500 text-sm mb-6">لم نجد أي مستخدمين مطابقين للفلاتر المحددة.</p>
                <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 bg-indigo-600 text-white font-bold text-sm rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 transition">
                    <i class="fas fa-plus"></i> إضافة مستخدم
                </a>
            </div>
            @endif
        </div>

        {{-- Suspend Modal --}}
        <div x-show="suspendModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="suspendModal.open = false"></div>
            <div class="relative bg-white rounded-2xl md:rounded-3xl w-full max-w-md overflow-hidden shadow-2xl border border-slate-200/50" @click.outside="suspendModal.open = false">
                <div class="p-5 border-b border-slate-100 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center shrink-0"><i class="fas fa-pause text-amber-600"></i></div>
                    <div>
                        <h3 class="font-bold text-slate-900">إيقاف مستخدم</h3>
                        <p class="text-xs text-slate-500" x-text="suspendModal.name"></p>
                    </div>
                </div>
                <form :action="suspendModal.url" method="POST" class="p-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب الإيقاف (اختياري)</label>
                        <textarea name="reason" rows="3" maxlength="500" placeholder="اذكر سبب الإيقاف..."
                                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="suspendModal.open = false" class="min-h-[44px] px-4 py-2 text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</button>
                        <button type="submit" class="min-h-[44px] px-6 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl shadow-lg shadow-amber-500/30 font-bold text-sm active:scale-95 transition-all">إيقاف</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function usersIndex() {
    return {
        openMenu: null,
        suspendModal: { open: false, url: '', name: '' },
        suspendUser(id, name) {
            this.suspendModal = { open: true, name: name, url: `/admin/users/${id}/suspend` };
        }
    }
}
</script>
@endsection