@extends('layouts.app')

@section('title', 'تفاصيل الخيار')

@section('content')

<div
    x-data="optionDetailsPage()"
    class="max-w-[100rem] mx-auto px-3 sm:px-5 lg:px-8 py-5 sm:py-7 space-y-6"
>

    {{-- =====================================================
        HEADER
    ====================================================== --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-700 via-indigo-600 to-violet-700 p-5 sm:p-7 text-white shadow-xl">

        <div class="absolute -left-10 -top-10 w-48 h-48 rounded-full bg-white/10 blur-2xl"></div>
        <div class="absolute right-20 bottom-0 w-40 h-40 rounded-full bg-violet-300/10 blur-2xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">

            <div>
                <div class="flex items-center gap-2 text-indigo-100 text-xs mb-3">
                    <a href="{{ route('admin.options.index') }}"
                       class="hover:text-white transition">
                        مكتبة الخيارات
                    </a>

                    <i class="fas fa-chevron-left text-[9px]"></i>

                    <span>تفاصيل الخيار</span>
                </div>

                <div class="flex items-center gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center">
                        <i class="fas fa-sliders-h text-2xl"></i>
                    </div>

                    <div>
                        <h1 class="text-xl sm:text-2xl font-black">
                            {{ $option->name }}
                        </h1>

                        <p class="text-indigo-100 text-xs mt-1">
                            تفاصيل وإدارة خيار المنتج
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">

                <a href="{{ route('admin.options.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-sm font-bold transition">

                    <i class="fas fa-arrow-right"></i>
                    العودة للمكتبة
                </a>

                <button
                    type="button"
                    @click="openEditModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-indigo-700 hover:bg-indigo-50 text-sm font-black shadow-lg transition">

                    <i class="fas fa-edit"></i>
                    تعديل الخيار
                </button>

            </div>
        </div>
    </section>


    {{-- =====================================================
        STATISTICS
    ====================================================== --}}
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">

        {{-- عدد القيم --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">

                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fas fa-list-ul"></i>
                </div>

                <span class="text-[10px] font-bold text-slate-400">
                    إجمالي القيم
                </span>
            </div>

            <p class="text-2xl font-black text-slate-900 tabular-nums"
               x-text="stats.values_count">
                {{ $stats['values_count'] }}
            </p>
        </div>

        {{-- الألوان --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">

                <div class="w-9 h-9 rounded-xl bg-pink-50 text-pink-600 flex items-center justify-center">
                    <i class="fas fa-palette"></i>
                </div>

                <span class="text-[10px] font-bold text-slate-400">
                    قيم الألوان
                </span>
            </div>

            <p class="text-2xl font-black text-slate-900 tabular-nums"
               x-text="stats.colors_count">
                {{ $stats['colors_count'] }}
            </p>
        </div>

        {{-- الصور --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">

                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fas fa-images"></i>
                </div>

                <span class="text-[10px] font-bold text-slate-400">
                    قيم الصور
                </span>
            </div>

            <p class="text-2xl font-black text-slate-900 tabular-nums"
               x-text="stats.images_count">
                {{ $stats['images_count'] }}
            </p>
        </div>

        {{-- التنويعات --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">

                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fas fa-cubes"></i>
                </div>

                <span class="text-[10px] font-bold text-slate-400">
                    التنويعات المرتبطة
                </span>
            </div>

            <p class="text-2xl font-black text-slate-900 tabular-nums"
               x-text="stats.variants_count">
                {{ $stats['variants_count'] }}
            </p>
        </div>

    </section>


    {{-- =====================================================
        OPTION INFORMATION
    ====================================================== --}}
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">

                <div>
                    <h2 class="font-black text-slate-800">
                        معلومات الخيار
                    </h2>

                    <p class="text-xs text-slate-400 mt-1">
                        المعلومات الأساسية للخيار
                    </p>
                </div>

                <span class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700">
                    #{{ $option->id }}
                </span>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-5">

                <div>
                    <p class="text-xs text-slate-400 mb-2">اسم الخيار</p>
                    <p class="font-bold text-slate-800">
                        {{ $option->name }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400 mb-2">نوع العرض</p>

                    @php
                        $displayTypes = [
                            'dropdown' => ['label' => 'قائمة منسدلة', 'icon' => 'fa-caret-square-down'],
                            'radio' => ['label' => 'اختيار دائري', 'icon' => 'fa-dot-circle'],
                            'color' => ['label' => 'ألوان', 'icon' => 'fa-palette'],
                            'image' => ['label' => 'صور', 'icon' => 'fa-image'],
                        ];

                        $type = $displayTypes[$option->display_type]
                            ?? ['label' => $option->display_type, 'icon' => 'fa-sliders-h'];
                    @endphp

                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold">
                        <i class="fas {{ $type['icon'] }}"></i>
                        {{ $type['label'] }}
                    </span>
                </div>

                <div>
                    <p class="text-xs text-slate-400 mb-2">الحقل مطلوب؟</p>

                    @if($option->is_required)
                        <span class="text-emerald-600 text-xs font-bold">
                            <i class="fas fa-check-circle ml-1"></i>
                            نعم
                        </span>
                    @else
                        <span class="text-slate-500 text-xs font-bold">
                            <i class="fas fa-minus-circle ml-1"></i>
                            لا
                        </span>
                    @endif
                </div>

                <div>
                    <p class="text-xs text-slate-400 mb-2">تاريخ الإنشاء</p>

                    <p class="text-sm font-bold text-slate-700">
                        {{ $option->created_at?->format('Y-m-d H:i') ?? '—' }}
                    </p>
                </div>

            </div>
        </div>


        {{-- بطاقة نوع الخيار --}}
        <div class="bg-gradient-to-br from-slate-900 to-slate-800 rounded-2xl p-5 text-white shadow-lg">

            <div class="w-12 h-12 rounded-xl bg-white/10 flex items-center justify-center mb-4">
                <i class="fas {{ $type['icon'] }} text-xl"></i>
            </div>

            <p class="text-xs text-slate-300 mb-2">
                طريقة عرض الخيارات
            </p>

            <h3 class="text-xl font-black">
                {{ $type['label'] }}
            </h3>

            <p class="text-xs text-slate-400 mt-3 leading-6">
                يتم استخدام هذا النوع عند عرض قيم الخيار للعميل أثناء اختيار مواصفات المنتج.
            </p>

        </div>

    </section>


    {{-- =====================================================
        VALUES
    ====================================================== --}}
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">

            <div>
                <h2 class="font-black text-slate-800">
                    قيم الخيار
                </h2>

                <p class="text-xs text-slate-400 mt-1">
                    جميع القيم المعرفة لهذا الخيار
                </p>
            </div>

            <span class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-black"
                  x-text="values.length + ' قيمة'">
                {{ $option->values->count() }} قيمة
            </span>

        </div>

        @if($option->values->isEmpty())

            <div class="py-14 text-center">

                <div class="w-16 h-16 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-4">
                    <i class="fas fa-list-ul text-2xl"></i>
                </div>

                <h3 class="font-bold text-slate-700">
                    لا توجد قيم لهذا الخيار
                </h3>

                <p class="text-xs text-slate-400 mt-2">
                    يمكنك إضافة القيم من خلال زر تعديل الخيار.
                </p>

            </div>

        @else

            {{-- Desktop table --}}
            <div class="hidden md:block overflow-x-auto">

                <table class="w-full text-sm text-right">

                    <thead class="bg-slate-50 text-slate-500 text-xs">
                        <tr>
                            <th class="px-5 py-4">#</th>
                            <th class="px-5 py-4">القيمة</th>
                            <th class="px-5 py-4">اللون</th>
                            <th class="px-5 py-4">الصورة</th>
                            <th class="px-5 py-4">التنويعات</th>
                            <th class="px-5 py-4">الترتيب</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        @foreach($option->values as $value)

                            <tr class="hover:bg-slate-50/70 transition">

                                <td class="px-5 py-4 text-slate-400 font-bold">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-5 py-4 font-bold text-slate-800">
                                    {{ $value->value }}
                                </td>

                                <td class="px-5 py-4">

                                    @if($value->color_hex)
                                        <div class="flex items-center gap-2">

                                            <span
                                                class="w-7 h-7 rounded-lg border border-slate-200 shadow-sm"
                                                style="background-color: {{ $value->color_hex }}">
                                            </span>

                                            <span class="text-xs font-mono text-slate-500">
                                                {{ $value->color_hex }}
                                            </span>

                                        </div>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif

                                </td>

                                <td class="px-5 py-4">

                                    @if($value->image_url)
                                        <img
                                            src="{{ $value->image_url }}"
                                            alt="{{ $value->value }}"
                                            class="w-11 h-11 rounded-xl object-cover border border-slate-200"
                                        >
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif

                                </td>

                                <td class="px-5 py-4">

                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold">
                                        {{ $value->variants->count() }}
                                    </span>

                                </td>

                                <td class="px-5 py-4 text-slate-500">
                                    {{ $value->position }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            {{-- Mobile cards --}}
            <div class="md:hidden p-3 space-y-3">

                @foreach($option->values as $value)

                    <div class="rounded-xl border border-slate-200 p-4">

                        <div class="flex items-center justify-between gap-3">

                            <div class="flex items-center gap-3 min-w-0">

                                @if($value->image_url)
                                    <img
                                        src="{{ $value->image_url }}"
                                        alt="{{ $value->value }}"
                                        class="w-12 h-12 rounded-xl object-cover border border-slate-200"
                                    >
                                @elseif($value->color_hex)
                                    <span
                                        class="w-12 h-12 rounded-xl border border-slate-200"
                                        style="background-color: {{ $value->color_hex }}">
                                    </span>
                                @else
                                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                        <i class="fas fa-tag"></i>
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800 truncate">
                                        {{ $value->value }}
                                    </p>

                                    <p class="text-[11px] text-slate-400 mt-1">
                                        الترتيب: {{ $value->position }}
                                    </p>
                                </div>

                            </div>

                            <span class="shrink-0 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold">
                                {{ $value->variants->count() }} تنويع
                            </span>

                        </div>

                        @if($value->color_hex)
                            <p class="text-xs text-slate-500 mt-3 font-mono" dir="ltr">
                                {{ $value->color_hex }}
                            </p>
                        @endif

                    </div>

                @endforeach

            </div>

        @endif

    </section>


    {{-- =====================================================
        EDIT MODAL
    ====================================================== --}}
    <div
        x-cloak
        x-show="showModal"
        x-transition.opacity
        class="fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-5"
        style="display:none"
    >

        <div
            class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm"
            @click="closeModal()">
        </div>

        <div
            x-transition.scale
            class="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white rounded-3xl shadow-2xl"
        >

            <div class="sticky top-0 z-10 flex items-center justify-between px-5 py-4 bg-white border-b border-slate-100">

                <div>
                    <h3 class="font-black text-slate-800">
                        تعديل الخيار
                    </h3>

                    <p class="text-xs text-slate-400 mt-1">
                        تعديل اسم الخيار وقيمه
                    </p>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600">
                    <i class="fas fa-times"></i>
                </button>

            </div>


            <form @submit.prevent="saveOption()" class="p-5 space-y-5">

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">
                        اسم الخيار
                    </label>

                    <input
                        type="text"
                        x-model="form.name"
                        required
                        maxlength="255"
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                        placeholder="مثال: اللون أو المقاس"
                    >

                    <p x-show="errors.name"
                       x-text="errors.name"
                       class="text-xs text-red-600 mt-1">
                    </p>
                </div>


                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">
                        نوع العرض
                    </label>

                    <select
                        x-model="form.display_type"
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500">

                        <option value="dropdown">قائمة منسدلة</option>
                        <option value="radio">اختيار دائري</option>
                        <option value="color">ألوان</option>
                        <option value="image">صور</option>

                    </select>
                </div>


                <div class="flex items-center justify-between gap-3">

                    <label class="text-sm font-bold text-slate-700">
                        قيم الخيار
                    </label>

                    <button
                        type="button"
                        @click="addValue()"
                        class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                        <i class="fas fa-plus ml-1"></i>
                        إضافة قيمة
                    </button>

                </div>


                <template x-for="(value, index) in form.values" :key="value.id || index">

                    <div class="p-4 rounded-2xl border border-slate-200 space-y-3">

                        <div class="flex items-center justify-between">

                            <span class="text-xs font-black text-slate-500"
                                  x-text="'القيمة ' + (index + 1)">
                            </span>

                            <button
                                type="button"
                                @click="removeValue(index)"
                                class="w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-100">
                                <i class="fas fa-trash-alt"></i>
                            </button>

                        </div>

                        <input
                            type="text"
                            x-model="value.value"
                            required
                            maxlength="255"
                            placeholder="اسم القيمة"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"
                        >

                        <div x-show="form.display_type === 'color'">

                            <label class="block text-xs font-bold text-slate-500 mb-2">
                                رمز اللون
                            </label>

                            <div class="flex items-center gap-3">

                                <input
                                    type="color"
                                    x-model="value.color_hex"
                                    class="w-12 h-10 rounded-lg border border-slate-200"
                                >

                                <input
                                    type="text"
                                    x-model="value.color_hex"
                                    placeholder="#000000"
                                    maxlength="7"
                                    dir="ltr"
                                    class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm font-mono"
                                >

                            </div>

                        </div>

                        <div x-show="form.display_type === 'image'">

                            <label class="block text-xs font-bold text-slate-500 mb-2">
                                رابط الصورة
                            </label>

                            <input
                                type="text"
                                x-model="value.image_url"
                                placeholder="رابط الصورة"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"
                            >

                        </div>

                        <input
                            type="hidden"
                            x-model="value.position"
                        >

                    </div>

                </template>


                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">

                    <button
                        type="button"
                        @click="closeModal()"
                        class="px-5 py-3 rounded-xl bg-slate-100 text-slate-600 text-sm font-bold">
                        إلغاء
                    </button>

                    <button
                        type="submit"
                        :disabled="saving"
                        class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-black disabled:opacity-50">

                        <span x-show="!saving">
                            <i class="fas fa-save ml-1"></i>
                            حفظ التعديلات
                        </span>

                        <span x-show="saving">
                            <i class="fas fa-spinner fa-spin ml-1"></i>
                            جارٍ الحفظ...
                        </span>

                    </button>

                </div>

            </form>

        </div>

    </div>


    {{-- Toast --}}
    <div
        x-cloak
        x-show="toast.show"
        x-transition
        class="fixed bottom-5 left-5 z-[120] px-5 py-3 rounded-xl shadow-xl text-white text-sm font-bold"
        :class="toast.type === 'success' ? 'bg-emerald-600' : 'bg-red-600'"
    >
        <span x-text="toast.message"></span>
    </div>

</div>


<script>
function optionDetailsPage() {
    return {
        showModal: false,
        saving: false,

        stats: @js($stats),

        values: @js($option->values->map(fn($value) => [
            'id' => $value->id,
            'value' => $value->value,
            'color_hex' => $value->color_hex,
            'image_url' => $value->image_url,
            'position' => $value->position,
        ])->values()),

        form: {
            name: '',
            display_type: 'dropdown',
            values: []
        },

        errors: {},

        toast: {
            show: false,
            message: '',
            type: 'success'
        },

        openEditModal() {
            this.form = {
                name: @js($option->name),
                display_type: @js($option->display_type),

                values: this.values.map(value => ({
                    ...value
                }))
            };

            this.errors = {};
            this.showModal = true;
        },

        closeModal() {
            if (this.saving) return;
            this.showModal = false;
        },

        addValue() {
            this.form.values.push({
                id: null,
                value: '',
                color_hex: '#000000',
                image_url: '',
                position: this.form.values.length + 1
            });
        },

        removeValue(index) {
            this.form.values.splice(index, 1);

            this.form.values.forEach((value, i) => {
                value.position = i + 1;
            });
        },

        showToast(message, type = 'success') {
            this.toast = {
                show: true,
                message,
                type
            };

            setTimeout(() => {
                this.toast.show = false;
            }, 3500);
        },

        async saveOption() {
            if (this.saving) return;

            this.saving = true;
            this.errors = {};

            try {
                const response = await fetch(
                    @js(route('admin.options.save')),
                    {
                        method: 'POST',

                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector(
                                'meta[name="csrf-token"]'
                            ).content
                        },

                        body: JSON.stringify({
                            id: @js($option->id),
                            name: this.form.name,
                            display_type: this.form.display_type,
                            values: this.form.values.map(value => ({
                                value: value.value,
                                color_hex: value.color_hex || null,
                                image_url: value.image_url || null,
                                position: value.position
                            }))
                        })
                    }
                );

                const data = await response.json();

                if (response.status === 422) {
                    Object.keys(data.errors || {}).forEach(key => {
                        this.errors[key] = data.errors[key][0];
                    });

                    this.showToast('يرجى مراجعة البيانات المدخلة', 'error');
                    return;
                }

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'تعذر حفظ التعديلات');
                }

                this.showToast(data.message || 'تم تحديث الخيار بنجاح');

                // تحديث بيانات الصفحة بعد نجاح الحفظ
                setTimeout(() => {
                    window.location.reload();
                }, 700);

            } catch (error) {
                console.error(error);

                this.showToast(
                    error.message || 'حدث خطأ أثناء حفظ البيانات',
                    'error'
                );

            } finally {
                this.saving = false;
            }
        }
    };
}
</script>

@endsection