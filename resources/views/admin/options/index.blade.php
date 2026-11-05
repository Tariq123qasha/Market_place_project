@extends('layouts.app')
@section('title', 'مكتبة الخيارات')

@section('content')
<div x-data="adminOptions()" class="bg-slate-50/70 min-h-screen">
    <div class="max-w-6xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">
        
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">مكتبة الخيارات</h1>
                <p class="text-[11px] sm:text-sm text-slate-500 mt-1">إدارة الألوان، المقاسات، وغيرها لاستخدامها في المنتجات</p>
            </div>
            <button @click="openModal()" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                <i class="fas fa-plus text-xs"></i>
                <span>إضافة خيار جديد</span>
            </button>
        </div>

        {{-- Search --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
            <form method="GET" action="{{ route('admin.options.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث باسم الخيار..." class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <button type="submit" class="px-6 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm rounded-xl transition-colors">بحث</button>
            </form>
        </div>

        {{-- Table --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
            <table class="w-full text-start">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">اسم الخيار</th>
                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">القيم</th>
                        <th class="px-6 py-4 text-end text-xs font-bold text-slate-500 uppercase">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($options as $opt)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-6 py-4 font-bold text-slate-800 text-sm">{{ $opt->name }}</td>
                        <td class="px-6 py-4 flex flex-wrap gap-1.5">
                            @foreach($opt->values as $val)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 rounded-lg text-xs">
                                    @if($opt->display_type === 'color')
                                        <span class="w-3 h-3 rounded-full border border-slate-300" style="background-color: {{ $val->color_hex ?? '#ccc' }}"></span>
                                    @endif
                                    {{ $val->value }}
                                </span>
                            @endforeach
                        </td>
                        <td class="px-6 py-4 text-end">
                            <div class="flex justify-end gap-2">
                                <button type="button" @click='editOption(@json($opt))' class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600"><i class="fas fa-pen text-xs"></i></button>
                                <form action="{{ route('admin.options.destroy', $opt->id) }}" method="POST" onsubmit="return confirm('حذف الخيار؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600"><i class="fas fa-trash text-xs"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="p-8 text-center text-slate-500">لا توجد خيارات مضافة. أضف خياراً جديداً.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $options->links() }}</div>
        </div>

        {{-- Modal (إضافة / تعديل) --}}
        <div x-show="isModalOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" style="display: none;">
            <div @click.away="isModalOpen = false" class="bg-white rounded-2xl w-full max-w-lg shadow-2xl flex flex-col max-h-[90vh]">
                <div class="p-4 border-b flex justify-between bg-slate-50">
                    <h3 class="font-bold text-slate-800" x-text="currentOption.id ? 'تعديل الخيار' : 'إضافة خيار جديد'"></h3>
                    <button type="button" @click="isModalOpen = false" class="w-8 h-8 rounded-lg hover:bg-slate-200 flex items-center justify-center text-slate-500"><i class="fas fa-times"></i></button>
                </div>
                
                {{-- ✅ مسار ثابت، وطريقة POST دائماً --}}
                <form action="{{ route('admin.options.save') }}" method="POST" class="flex flex-col overflow-hidden">
                    @csrf 
                    {{-- حقل ID مخفي --}}
                    <input type="hidden" name="id" x-model="currentOption.id">
                    
                    <div class="p-5 overflow-y-auto space-y-4">
                        <div>
                            <label class="block text-xs font-bold mb-1">اسم الخيار</label>
                            <input type="text" name="name" x-model="currentOption.name" required class="w-full px-4 py-2 border rounded-xl focus:border-indigo-500 outline-none" placeholder="مثال: اللون، المقاس">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">طريقة العرض</label>
                            <select name="display_type" x-model="currentOption.display_type" class="w-full px-4 py-2 border rounded-xl focus:border-indigo-500 outline-none">
                                <option value="dropdown">قائمة منسدلة</option>
                                <option value="radio">أزرار</option>
                                <option value="color">ألوان (مع كود اللون)</option>
                                <option value="image">صور</option>
                            </select>
                        </div>
                        
                        <div class="border-t pt-4">
                            <label class="block text-xs font-bold mb-2">القيم المتاحة</label>
                            <template x-for="(val, idx) in currentOption.values" :key="idx">
                                <div class="flex items-center gap-2 mb-2">
                                    <input type="text" :name="'values['+idx+'][value]'" x-model="val.value" required class="flex-1 px-3 py-1.5 border rounded-lg focus:border-indigo-500 outline-none" placeholder="مثال: أحمر">
                                    <input type="color" x-show="currentOption.display_type === 'color'" :name="'values['+idx+'][color_hex]'" x-model="val.color_hex" class="w-10 h-9 p-0 border-0 rounded cursor-pointer shrink-0">
                                    <button type="button" @click="currentOption.values.splice(idx, 1)" class="w-8 h-8 flex items-center justify-center text-rose-500 hover:bg-rose-50 rounded-lg"><i class="fas fa-times"></i></button>
                                </div>
                            </template>
                            <button type="button" @click="currentOption.values.push({value: '', color_hex: '#000000'})" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 mt-2"><i class="fas fa-plus me-1"></i> إضافة قيمة</button>
                        </div>
                    </div>
                    
                    <div class="p-4 border-t bg-slate-50 flex justify-end gap-2">
                        <button type="button" @click="isModalOpen = false" class="px-5 py-2.5 text-slate-600 font-bold text-sm bg-white border border-slate-200 rounded-xl hover:bg-slate-50">إلغاء</button>
                        <button type="submit" class="px-5 py-2.5 text-white font-bold text-sm bg-indigo-600 rounded-xl hover:bg-indigo-700 shadow-md shadow-indigo-500/30">حفظ الخيار</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function adminOptions() {
        return {
            isModalOpen: false,
            currentOption: { id: null, name: '', display_type: 'dropdown', values: [] },
            
            openModal() {
                // تصفير البيانات (بدون ID) للإضافة
                this.currentOption = { id: null, name: '', display_type: 'dropdown', values: [{ value: '', color_hex: '#000000' }] };
                this.isModalOpen = true;
            },
            
            editOption(opt) {
                // نسخ البيانات (مع ID) للتعديل
                this.currentOption = JSON.parse(JSON.stringify(opt));
                this.isModalOpen = true;
            }
        }
    }
</script>
@endpush
@endsection