{{-- resources/views/admin/users/partials/_table.blade.php --}}
@if($users->count() > 0)
    
    {{-- ✅ جدول الكمبيوتر (المكون) --}}
    <x-desktop-table :headers="['المستخدم', 'النوع', 'الحالة', 'آخر دخول', 'إجراءات']">
        @foreach($users as $user)
        <tr class="hover:bg-slate-50/70 transition-colors duration-150" id="user-row-{{ $user->id }}">
            <td class="px-5 py-4">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ $user->avatar_url }}" class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->full_name) }}&background=6366f1&color=fff';">
                    <div class="min-w-0">
                        <a href="{{ route('admin.users.show', $user) }}" class="font-bold text-slate-900 hover:text-indigo-600 truncate block text-sm">{{ $user->full_name }}</a>
                        <p class="text-[11px] text-slate-500 truncate mt-0.5" dir="ltr">{{ $user->email ?? $user->phone ?? '—' }}</p>
                    </div>
                </div>
            </td>
            <td class="px-4 py-4">
                @php
                    $typeColors = ['super_admin' => 'rose', 'admin' => 'orange', 'support' => 'violet', 'branch' => 'emerald', 'delivery_agent' => 'amber', 'customer' => 'cyan'];
                    $color = $typeColors[$user->user_type] ?? 'slate';
                @endphp
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $color }}-100 text-{{ $color }}-700 border border-{{ $color }}-200/60 text-[11px] font-bold rounded-full">
                    {{ $user->user_type_label }}
                </span>
            </td>
            <td class="px-4 py-4 text-center">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-bold rounded-full border transition-colors duration-150"
                      :class="userStatuses[{{ $user->id }}] === 'active' ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-rose-100 text-rose-700 border-rose-200'">
                    <span class="w-1.5 h-1.5 rounded-full transition-colors duration-150" 
                          :class="userStatuses[{{ $user->id }}] === 'active' ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                    <span x-text="userStatuses[{{ $user->id }}] === 'active' ? 'نشط' : 'موقوف'"></span>
                </span>
            </td>
            <td class="px-4 py-4 text-center">
                <p class="text-[11px] text-slate-600">{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'لم يسجل بعد' }}</p>
            </td>
            <td class="px-5 py-4 text-end">
                <div class="relative inline-block" @click.outside="openMenu = null">
                    <button @click="openMenu = openMenu === {{ $user->id }} ? null : {{ $user->id }}" class="w-10 h-10 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-500 transition-colors duration-150">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                    <div x-show="openMenu === {{ $user->id }}" x-cloak x-transition.opacity.duration.150ms class="absolute end-0 mt-1 w-48 bg-white rounded-xl shadow-xl border border-slate-200/70 overflow-hidden z-20">
                        <a href="{{ route('admin.users.show', $user) }}" class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i class="fas fa-eye text-slate-400 w-4 text-center"></i> عرض</a>
                        <a href="{{ route('admin.users.edit', $user) }}" class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i class="fas fa-edit text-slate-400 w-4 text-center"></i> تعديل</a>
                        <button x-show="userStatuses[{{ $user->id }}] === 'active'" @click="suspendUser({{ $user->id }}, '{{ $user->full_name }}'); openMenu = null" class="w-full text-start flex items-center gap-2 px-4 py-2.5 text-sm font-bold text-amber-700 hover:bg-amber-50"><i class="fas fa-pause w-4 text-center"></i> إيقاف مؤقت</button>
                        <button x-show="userStatuses[{{ $user->id }}] !== 'active'" @click="changeStatus({{ $user->id }}, 'activate'); openMenu = null" class="w-full text-start flex items-center gap-2 px-4 py-2.5 text-sm font-bold text-emerald-700 hover:bg-emerald-50"><i class="fas fa-play w-4 text-center"></i> تنشيط</button>
                        <div class="border-t border-slate-100"></div>
                        <button @click="deleteUser({{ $user->id }}, '{{ $user->full_name }}'); openMenu = null" class="w-full text-start flex items-center gap-2 px-4 py-2.5 text-sm font-bold text-rose-600 hover:bg-rose-50"><i class="fas fa-trash w-4 text-center"></i> حذف</button>
                    </div>
                </div>
            </td>
        </tr>
        @endforeach
    </x-desktop-table>

    {{-- ✅ بطاقات الجوال (المكون) --}}
    <div class="lg:hidden divide-y divide-slate-100">
        @foreach($users as $user)
            @php
                $typeColors = ['super_admin' => 'rose', 'admin' => 'orange', 'support' => 'violet', 'branch' => 'emerald', 'delivery_agent' => 'amber', 'customer' => 'cyan'];
                $typeColor = $typeColors[$user->user_type] ?? 'slate';
            @endphp

            <x-mobile-card 
                :image="$user->avatar_url"
                :title="$user->full_name"
                :subtitle="$user->email ?? $user->phone ?? '—'"
                :status-color="$user->status === 'active' ? 'emerald' : 'rose'"
                :status-label="$user->status === 'active' ? 'نشط' : 'موقوف'"
                :type-color="$typeColor"
                :type-label="$user->user_type_label"
                :id="'user-row-mob-'.$user->id"
            >
                <x-slot name="actions">
                    <a href="{{ route('admin.users.show', $user) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-sky-50 text-sky-700 font-bold text-xs rounded-xl active:scale-95 transition-all duration-150"><i class="fas fa-eye text-[10px]"></i> عرض</a>
                    <a href="{{ route('admin.users.edit', $user) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all duration-150"><i class="fas fa-edit text-[10px]"></i> تعديل</a>
                    
                    <button x-show="userStatuses[{{ $user->id }}] === 'active'" @click="suspendUser({{ $user->id }}, '{{ $user->full_name }}')" class="inline-flex items-center justify-center w-11 h-11 bg-amber-50 text-amber-700 rounded-xl active:scale-95 transition-all duration-150">
                        <i class="fas fa-pause text-xs"></i>
                    </button>
                    <button x-show="userStatuses[{{ $user->id }}] !== 'active'" @click="changeStatus({{ $user->id }}, 'activate')" class="inline-flex items-center justify-center w-11 h-11 bg-emerald-50 text-emerald-700 rounded-xl active:scale-95 transition-all duration-150">
                        <i class="fas fa-play text-xs"></i>
                    </button>
                </x-slot>
            </x-mobile-card>
        @endforeach
    </div>

    {{-- ✅ الترقيم (المكون) --}}
    <x-pagination :paginator="$users" />

@else
    <div class="p-12 text-center">
        <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-users text-slate-400 text-3xl"></i></div>
        <h3 class="text-lg font-bold text-slate-900 mb-2">لا يوجد مستخدمون</h3>
        <p class="text-slate-500 text-sm mb-6">لم نجد أي مستخدمين مطابقين للفلاتر المحددة.</p>
    </div>
@endif