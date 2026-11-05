@extends('layouts.app')
@section('title', 'تعديل منطقة شحن')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8 max-w-5xl">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-edit text-white text-base sm:text-xl"></i></div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تعديل: {{ $zone->name }}</h1>
                    <p class="text-[10px] sm:text-xs text-amber-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> تحديث بيانات المنطقة وطرق الشحن</p>
                </div>
            </div>
        </div>

        {{-- Flash --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- Zone Data --}}
        <form action="{{ route('branch.shipping.zones.update', $zone) }}" method="POST" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            @csrf @method('PUT')
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0"><i class="fas fa-map text-white text-[10px]"></i></div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">بيانات المنطقة</h2>
            </div>
            <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم المنطقة <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ $zone->name }}" required class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الدول</label>
                    <input type="text" name="countries[]" value="{{ implode(',', $zone->countries ?? []) }}" placeholder="SA" dir="ltr" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">المدن</label>
                    <input type="text" name="cities[]" value="{{ implode(',', $zone->cities ?? []) }}" placeholder="الرياض, جدة, الدمام" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">المناطق</label>
                    <input type="text" name="regions[]" value="{{ implode(',', $zone->regions ?? []) }}" placeholder="المنطقة الوسطى" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                </div>
            </div>
            <div class="px-4 sm:px-5 pb-4">
                <label class="flex items-center gap-3 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[52px]">
                    <input type="checkbox" name="is_active" value="1" {{ $zone->is_active ? 'checked' : '' }} class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                    <span class="font-bold text-slate-700 text-sm">نشطة</span>
                </label>
            </div>
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] px-6 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-sync text-xs"></i>
                    <span>تحديث المنطقة</span>
                </button>
            </div>
        </form>

        {{-- Shipping Methods --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0"><i class="fas fa-shipping-fast text-white text-[10px]"></i></div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">طرق الشحن</h2>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($zone->methods as $method)
                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-slate-900 text-sm">{{ $method->name }}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                            <span class="font-bold text-emerald-600 tabular-nums">{{ $method->base_cost }} ر.س</span>
                            @if($method->pricing_type === 'weight_based' && $method->cost_per_kg)
                            <span class="text-slate-400"> • </span><span>+ {{ $method->cost_per_kg }} ر.س/كجم</span>
                            @elseif($method->pricing_type === 'price_based' && $method->cost_percentage)
                            <span class="text-slate-400"> • </span><span>+ {{ $method->cost_percentage }}% من قيمة الطلب</span>
                            @endif
                            <span class="text-slate-400"> • </span><span>{{ $method->estimated_days_min }}-{{ $method->estimated_days_max }} يوم</span>
                            @if($method->free_shipping_enabled)
                            <span class="text-slate-400"> • </span><span class="text-emerald-600 font-bold"><i class="fas fa-gift text-[9px]"></i> شحن مجاني</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex gap-1.5 shrink-0">
    <button type="button" 
        onclick="editMethod(this)" 
        data-id="{{ $method->id }}"
        data-name="{{ $method->name }}"
        data-code="{{ $method->code }}"
        data-carrier_id="{{ $method->carrier_id }}"
        data-pricing_type="{{ $method->pricing_type }}"
        data-base_cost="{{ $method->base_cost }}"
        data-cost_per_kg="{{ $method->cost_per_kg }}"
        data-cost_percentage="{{ $method->cost_percentage }}"
        data-max_cost="{{ $method->max_cost }}"
        data-max_weight_kg="{{ $method->max_weight_kg }}"
        data-estimated_days_min="{{ $method->estimated_days_min }}"
        data-estimated_days_max="{{ $method->estimated_days_max }}"
        data-free_shipping_enabled="{{ $method->free_shipping_enabled ? 1 : 0 }}"
        data-free_shipping_min_amount="{{ $method->free_shipping_min_amount }}"
        data-free_shipping_min_weight="{{ $method->free_shipping_min_weight }}"
        class="inline-flex items-center justify-center w-9 h-9 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 hover:border-sky-200 rounded-lg active:scale-95 transition-all" 
        title="تعديل">
    <i class="fas fa-edit text-[10px]"></i>
</button>
                        <form action="{{ route('branch.shipping.methods.destroy', $method) }}" method="POST" onsubmit="return confirm('حذف الطريقة؟')" class="inline-flex">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all" title="حذف">
                                <i class="fas fa-trash text-[10px]"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center"><div class="w-14 h-14 mx-auto mb-2 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-shipping-fast text-slate-400 text-xl"></i></div><p class="text-slate-500 font-bold text-sm">لا توجد طرق شحن بعد</p></div>
                @endforelse
            </div>

            {{-- Add Method --}}
            <div class="p-4 sm:p-5 border-t-2 border-indigo-200/60 bg-gradient-to-br from-indigo-50 to-purple-50">
                <h3 class="font-bold text-slate-900 text-sm mb-3 flex items-center gap-2"><i class="fas fa-plus-circle text-indigo-600"></i> إضافة طريقة شحن جديدة</h3>
                <form action="{{ route('branch.shipping.methods.store', $zone) }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">اسم الطريقة <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" placeholder="شحن عادي" required class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">الكود <span class="text-rose-500">*</span></label>
                        <input type="text" name="code" placeholder="standard" required dir="ltr" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">شركة الشحن</label>
                        <select name="carrier_id" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                            <option value="">شحن يدوي</option>
                            @foreach($carriers as $carrier)
                            <option value="{{ $carrier->id }}">{{ $carrier->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">نوع التسعير <span class="text-rose-500">*</span></label>
                        <select name="pricing_type" id="pricing_type" onchange="togglePricingFields()" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                            <option value="flat_rate">سعر ثابت</option>
                            <option value="weight_based">حسب الوزن</option>
                            <option value="price_based">حسب السعر</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">التكلفة الأساسية <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" name="base_cost" placeholder="0.00" required class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                    </div>

                    {{-- Weight Fields --}}
                    <div id="weight_fields" class="hidden md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-700 mb-1">سعر الكيلو (ر.س)</label>
                            <input type="number" step="0.01" name="cost_per_kg" placeholder="5.00" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-700 mb-1">الوزن الأقصى (كجم)</label>
                            <input type="number" step="0.01" name="max_weight_kg" placeholder="20" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                        </div>
                    </div>

                    {{-- Price Fields --}}
                    <div id="price_fields" class="hidden md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-700 mb-1">النسبة المئوية %</label>
                            <input type="number" step="0.01" name="cost_percentage" placeholder="5" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-700 mb-1">الحد الأقصى للتكلفة (ر.س)</label>
                            <input type="number" step="0.01" name="max_cost" placeholder="100" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                        </div>
                    </div>

                    {{-- Free Shipping --}}
                    <div class="md:col-span-2 border-t border-indigo-200/60 pt-3">
                        <label class="flex items-center gap-3 p-3 bg-white border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-emerald-50/50 transition min-h-[48px] mb-3">
                            <input type="checkbox" name="free_shipping_enabled" value="1" id="free_shipping_enabled" class="w-5 h-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                            <span class="font-bold text-slate-700 text-sm">تفعيل الشحن المجاني</span>
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-700 mb-1">الحد الأدنى لقيمة الطلب (ر.س)</label>
                                <input type="number" step="0.01" name="free_shipping_min_amount" placeholder="500" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-700 mb-1">الحد الأدنى للوزن (كجم)</label>
                                <input type="number" step="0.01" name="free_shipping_min_weight" placeholder="5" class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">أيام التوصيل (حد أدنى) <span class="text-rose-500">*</span></label>
                        <input type="number" name="estimated_days_min" placeholder="3" required class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">أيام التوصيل (حد أقصى) <span class="text-rose-500">*</span></label>
                        <input type="number" name="estimated_days_max" placeholder="7" required class="w-full min-h-[44px] px-4 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
                    </div>

                    <div class="md:col-span-2">
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-[0.98] transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>إضافة طريقة الشحن</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// دالة التبديل بين الحقول في الفورم الرئيسي
function togglePricingFields() {
    const type = document.getElementById('pricing_type').value;
    document.getElementById('weight_fields').classList.toggle('hidden', type !== 'weight_based');
    document.getElementById('price_fields').classList.toggle('hidden', type !== 'price_based');
}
document.addEventListener('DOMContentLoaded', togglePricingFields);

// دالة التبديل بين الحقول في المودال (فورم التعديل)
function toggleEditPricingFields() {
    const type = document.getElementById('edit_pricing_type').value;
    document.getElementById('edit_weight_fields').classList.toggle('hidden', type !== 'weight_based');
    document.getElementById('edit_weight_fields').classList.toggle('grid', type === 'weight_based');
    document.getElementById('edit_price_fields').classList.toggle('hidden', type !== 'price_based');
    document.getElementById('edit_price_fields').classList.toggle('grid', type === 'price_based');
}

// دالة فتح المودال وتعبئة البيانات
function editMethod(btn) {
    // جلب البيانات من زر التعديل
    const data = btn.dataset;
    
    // تعبئة حقول الفورم
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_name').value = data.name;
    document.getElementById('edit_code').value = data.code;
    document.getElementById('edit_carrier_id').value = data.carrier_id || '';
    document.getElementById('edit_pricing_type').value = data.pricing_type;
    document.getElementById('edit_base_cost').value = data.base_cost;
    document.getElementById('edit_cost_per_kg').value = data.cost_per_kg || '';
    document.getElementById('edit_cost_percentage').value = data.cost_percentage || '';
    document.getElementById('edit_max_cost').value = data.max_cost || '';
    document.getElementById('edit_max_weight_kg').value = data.max_weight_kg || '';
    document.getElementById('edit_estimated_days_min').value = data.estimated_days_min;
    document.getElementById('edit_estimated_days_max').value = data.estimated_days_max;
    
    // الشحن المجاني
    document.getElementById('edit_free_shipping_enabled').checked = data.free_shipping_enabled == '1';
    document.getElementById('edit_free_shipping_min_amount').value = data.free_shipping_min_amount || '';
    document.getElementById('edit_free_shipping_min_weight').value = data.free_shipping_min_weight || '';

    // تحديد رابط الفورم (Action) بناءً على الـ ID
    // تأكد أن الـ route هنا يطابق الـ route الخاص بك في web.php
    let updateUrl = "{{ route('branch.shipping.methods.update', ':id') }}";
    updateUrl = updateUrl.replace(':id', data.id);
    document.getElementById('editMethodForm').action = updateUrl;

    // إظهار الحقول الصحيحة بناءً على نوع التسعير
    toggleEditPricingFields();

    // إظهار المودال
    document.getElementById('editMethodModal').classList.remove('hidden');
}

// دالة إغلاق المودال
function closeEditModal() {
    document.getElementById('editMethodModal').classList.add('hidden');
}
</script>
{{-- Modal لتعديل طريقة الشحن --}}
<div id="editMethodModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center p-4 border-b border-slate-100 bg-slate-50 sticky top-0">
            <h3 class="font-bold text-slate-900">تعديل طريقة الشحن</h3>
            <button onclick="closeEditModal()" class="text-slate-400 hover:text-rose-500"><i class="fas fa-times"></i></button>
        </div>
        
        <form id="editMethodForm" method="POST" class="p-4 space-y-3">
            @csrf
            @method('PUT')
            
            <input type="hidden" name="id" id="edit_id">
            
            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">اسم الطريقة <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="edit_name" required class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
            </div>
            
            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">الكود <span class="text-rose-500">*</span></label>
                <input type="text" name="code" id="edit_code" required dir="ltr" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">شركة الشحن</label>
                <select name="carrier_id" id="edit_carrier_id" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                    <option value="">شحن يدوي</option>
                    @foreach($carriers as $carrier)
                    <option value="{{ $carrier->id }}">{{ $carrier->display_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">نوع التسعير <span class="text-rose-500">*</span></label>
                <select name="pricing_type" id="edit_pricing_type" onchange="toggleEditPricingFields()" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                    <option value="flat_rate">سعر ثابت</option>
                    <option value="weight_based">حسب الوزن</option>
                    <option value="price_based">حسب السعر</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">التكلفة الأساسية <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" name="base_cost" id="edit_base_cost" required class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 outline-none">
            </div>

            {{-- Weight Fields --}}
            <div id="edit_weight_fields" class="hidden grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">سعر الكيلو (ر.س)</label>
                    <input type="number" step="0.01" name="cost_per_kg" id="edit_cost_per_kg" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">الوزن الأقصى (كجم)</label>
                    <input type="number" step="0.01" name="max_weight_kg" id="edit_max_weight_kg" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums outline-none">
                </div>
            </div>

            {{-- Price Fields --}}
            <div id="edit_price_fields" class="hidden grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">النسبة المئوية %</label>
                    <input type="number" step="0.01" name="cost_percentage" id="edit_cost_percentage" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">الحد الأقصى للتكلفة (ر.س)</label>
                    <input type="number" step="0.01" name="max_cost" id="edit_max_cost" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums outline-none">
                </div>
            </div>

            {{-- Free Shipping --}}
            <div class="border-t border-slate-200 pt-3">
                <label class="flex items-center gap-3 p-2 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer mb-2">
                    <input type="checkbox" name="free_shipping_enabled" value="1" id="edit_free_shipping_enabled" class="w-5 h-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="font-bold text-slate-700 text-xs">تفعيل الشحن المجاني</span>
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">الحد الأدنى للطلب</label>
                        <input type="number" step="0.01" name="free_shipping_min_amount" id="edit_free_shipping_min_amount" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">الحد الأدنى للوزن</label>
                        <input type="number" step="0.01" name="free_shipping_min_weight" id="edit_free_shipping_min_weight" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">أيام التوصيل (أدنى) <span class="text-rose-500">*</span></label>
                    <input type="number" name="estimated_days_min" id="edit_estimated_days_min" required class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">أيام التوصيل (أقصى) <span class="text-rose-500">*</span></label>
                    <input type="number" name="estimated_days_max" id="edit_estimated_days_max" required class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none">
                </div>
            </div>

            <div class="pt-4 flex gap-2">
                <button type="submit" class="flex-1 min-h-[48px] bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold rounded-xl shadow-lg">حفظ التعديلات</button>
                <button type="button" onclick="closeEditModal()" class="flex-1 min-h-[48px] bg-slate-100 text-slate-700 font-bold rounded-xl">إلغاء</button>
            </div>
        </form>
    </div>
</div>
@endsection