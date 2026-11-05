@php $isEdit = $user !== null; @endphp

<div class="space-y-4 sm:space-y-6">

    {{-- ═══════════════ نوع الحساب (فقط في الإنشاء) ═══════════════ --}}
    @unless($isEdit)
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                <i class="fas fa-user-tag text-white text-xs"></i>
            </div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">نوع الحساب</h2>
        </div>
        <div class="p-4 sm:p-5">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                @foreach($userTypeOptions as $type)
                <label class="relative cursor-pointer">
                    <input type="radio" name="user_type" value="{{ $type->value }}"
                           x-model="form.user_type"
                           class="peer sr-only" @checked(old('user_type') === $type->value)>
                    <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:shadow-md transition-all text-center flex flex-col items-center justify-center min-h-[100px]">
                        <i class="fas {{ $type->icon() }} text-2xl text-slate-400 peer-checked:text-indigo-600 mb-2 transition-colors"></i>
                        <p class="text-xs sm:text-sm font-bold text-slate-700 peer-checked:text-indigo-800">{{ $type->label() }}</p>
                    </div>
                </label>
                @endforeach
            </div>
            @error('user_type')<p class="text-rose-500 text-xs mt-2 font-bold">{{ $message }}</p>@enderror
        </div>
    </div>
    @else
    <input type="hidden" name="user_type_hidden" value="{{ $user->user_type }}">
    @endunless

    {{-- ═══════════════ البيانات الأساسية ═══════════════ --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md flex items-center justify-center shrink-0">
                <i class="fas fa-user text-white text-xs"></i>
            </div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">البيانات الأساسية</h2>
        </div>

        <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">الاسم الأول <span class="text-rose-500">*</span></label>
                <input type="text" name="first_name" value="{{ old('first_name', $user?->first_name) }}" required
                       class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('first_name') border-rose-300 @enderror">
                @error('first_name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم العائلة <span class="text-rose-500">*</span></label>
                <input type="text" name="last_name" value="{{ old('last_name', $user?->last_name) }}" required
                       class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('last_name') border-rose-300 @enderror">
                @error('last_name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">البريد الإلكتروني</label>
                <input type="email" name="email" dir="ltr" value="{{ old('email', $user?->email) }}" placeholder="user@example.com"
                       class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('email') border-rose-300 @enderror">
                @error('email')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم الهاتف</label>
                <input type="text" name="phone" dir="ltr" value="{{ old('phone', $user?->phone) }}" placeholder="+967712345678"
                       class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('phone') border-rose-300 @enderror">
                @error('phone')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    كلمة المرور {{ $isEdit ? '(اتركها فارغة لعدم التغيير)' : '*' }}
                </label>
                <input type="password" name="password" dir="ltr" {{ $isEdit ? '' : 'required' }}
                       class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('password') border-rose-300 @enderror">
                @error('password')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">تأكيد كلمة المرور</label>
                <input type="password" name="password_confirmation" dir="ltr" {{ $isEdit ? '' : 'required' }}
                       class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">الحالة <span class="text-rose-500">*</span></label>
                <select name="status" required class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('status') border-rose-300 @enderror">
                    @foreach($statusOptions as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $user?->status) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                @error('status')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- ═══════════════ قسم الفرع ═══════════════ --}}
    <template x-if="form.user_type === 'branch'">
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-emerald-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-store text-white text-xs"></i>
                </div>
                <h2 class="font-bold text-emerald-900 text-sm sm:text-base">بيانات الفرع والمتجر</h2>
            </div>

            <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الخطة</label>
                    <select name="branch[plan]" class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 outline-none transition-all">
                        <option value="basic">أساسية</option>
                        <option value="pro">احترافية</option>
                        <option value="premium">مميزة</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">نسبة العمولة %</label>
                    <input type="number" name="branch[commission_rate]" step="0.01" min="0" max="100" value="10"
                           class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 outline-none transition-all">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم المتجر</label>
                    <input type="text" name="store[name]" placeholder="سيُنشأ تلقائياً إذا تُرك فارغاً"
                           class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 outline-none transition-all">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">وصف المتجر</label>
                    <textarea name="store[description]" rows="2"
                              class="w-full bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 outline-none transition-all resize-none"></textarea>
                </div>
            </div>
        </div>
    </template>

    {{-- ═══════════════ قسم المندوب ═══════════════ --}}
    <template x-if="form.user_type === 'delivery_agent'">
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-amber-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-motorcycle text-white text-xs"></i>
                </div>
                <h2 class="font-bold text-amber-900 text-sm sm:text-base">بيانات المندوب</h2>
            </div>

            <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع التعاقد</label>
                    <select name="agent[agent_type]" class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 outline-none transition-all">
                        <option value="full_time">دوام كامل</option>
                        <option value="part_time">دوام جزئي</option>
                        <option value="freelance">عمل حر</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم الموظف</label>
                    <input type="text" name="agent[employee_number]"
                           class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 outline-none transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الرقم الوطني</label>
                    <input type="text" name="agent[national_id]"
                           class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 outline-none transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم رخصة القيادة</label>
                    <input type="text" name="agent[driver_license_number]"
                           class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 outline-none transition-all">
                </div>
            </div>
        </div>
    </template>

    {{-- ═══════════════ أزرار الحفظ ═══════════════ --}}
    <div class="flex flex-col sm:flex-row justify-end gap-3 pt-2">
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex items-center justify-center min-h-[52px] px-8 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">
            إلغاء
        </a>
        <button type="submit"
                class="inline-flex items-center justify-center gap-2 min-h-[52px] px-8 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
            <i class="fas fa-save"></i>
            <span>{{ $isEdit ? 'حفظ التعديلات' : 'إنشاء المستخدم' }}</span>
        </button>
    </div>
</div>

@push('scripts')
<script>
function userForm(mode) {
    return {
        form: {
            user_type: '{{ old('user_type', $user?->user_type ?? 'support') }}',
        },
        init() {
            // مزامنة عند تغيير نوع الحساب (فقط في create)
            this.$watch('form.user_type', (val) => {
                // يمكن إضافة منطق إضافي هنا
            });
        }
    }
}
</script>
@endpush