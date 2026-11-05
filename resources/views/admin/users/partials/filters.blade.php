<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden mb-4 sm:mb-6"
     x-data="{ expanded: {{ request()->hasAny(['search','user_type','status','email_verified','phone_verified','has_branch','has_agent','created_from','created_to']) ? 'true' : 'false' }} }">

    <button @click="expanded = !expanded" class="w-full flex items-center justify-between p-4 sm:p-5 hover:bg-slate-50 transition-colors">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center shrink-0">
                <i class="fas fa-filter text-indigo-600 text-xs"></i>
            </div>
            <span class="font-bold text-slate-900 text-sm sm:text-base">الفلاتر والبحث</span>
            @if(request()->hasAny(['search','user_type','status','created_from','created_to']))
                <span class="px-2 py-0.5 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full">مُفعّل</span>
            @endif
        </div>
        <i class="fas fa-chevron-down text-slate-400 text-xs transition-transform duration-300" :class="expanded ? 'rotate-180' : ''"></i>
    </button>

    <form method="GET" x-show="expanded" x-collapse class="border-t border-slate-100 p-4 sm:p-5">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">

            {{-- Search --}}
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">البحث</label>
                <div class="relative">
                    <i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="اسم، بريد، أو هاتف..."
                           class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl ps-10 pe-4 py-3 text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                </div>
            </div>

            {{-- User Type --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع الحساب</label>
                <select name="user_type" class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <option value="">كل الأنواع</option>
                    @foreach($userTypeOptions as $type)
                        <option value="{{ $type->value }}" @selected(request('user_type') === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Status --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">الحالة</label>
                <select name="status" class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <option value="">كل الحالات</option>
                    @foreach($statusOptions as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Created From --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">تاريخ التسجيل من</label>
                <input type="date" name="created_from" value="{{ request('created_from') }}" dir="ltr"
                       class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>

            {{-- Created To --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">تاريخ التسجيل إلى</label>
                <input type="date" name="created_to" value="{{ request('created_to') }}" dir="ltr"
                       class="w-full min-h-[48px] bg-slate-50 border-2 border-slate-200 rounded-xl px-4 py-3 text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
        </div>

        {{-- Checkboxes --}}
        <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap gap-4 sm:gap-6">
            <label class="inline-flex items-center gap-2 cursor-pointer group">
                <input type="checkbox" name="email_verified" value="1" @checked(request('email_verified'))
                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                <span class="text-sm font-bold text-slate-700 group-hover:text-indigo-700 transition-colors">بريد موثّق فقط</span>
            </label>

            <label class="inline-flex items-center gap-2 cursor-pointer group">
                <input type="checkbox" name="has_branch" value="1" @checked(request('has_branch'))
                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                <span class="text-sm font-bold text-slate-700 group-hover:text-indigo-700 transition-colors">يملك فرع</span>
            </label>

            <label class="inline-flex items-center gap-2 cursor-pointer group">
                <input type="checkbox" name="has_agent" value="1" @checked(request('has_agent'))
                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                <span class="text-sm font-bold text-slate-700 group-hover:text-indigo-700 transition-colors">مندوب توصيل</span>
            </label>
        </div>

        {{-- Hidden sort --}}
        <input type="hidden" name="sort" value="{{ request('sort', 'created_at') }}">
        <input type="hidden" name="order" value="{{ request('order', 'desc') }}">

        {{-- Actions --}}
        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.users.index') }}" class="min-h-[44px] px-4 py-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-xl text-sm font-bold transition-all flex items-center">إعادة تعيين</a>
            <button type="submit" class="min-h-[44px] px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-lg shadow-indigo-500/30 text-sm font-bold active:scale-95 transition-all">
                <i class="fas fa-filter me-1.5 text-xs"></i> تطبيق
            </button>
        </div>
    </form>
</div>