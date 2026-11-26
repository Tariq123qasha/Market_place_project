{{-- resources/views/admin/banners/partials/_table.blade.php --}}

@php
$placementLabels = [
'home_hero'      => 'البنر الرئيسي',
'home_secondary' => 'بنر ثانوي',
'sidebar'        => 'الشريط الجانبي',
'footer'         => 'أسفل الصفحة',
];

$getBannerImage = function ($banner) {
    $image = trim((string) ($banner->image_url_desktop ?? ''));

    if ($image === '') {
        return asset('images/placeholder-banner.webp');
    }

    return asset('uploads/' . ltrim($image, '/'));
};

@endphp

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">{{-- Desktop Table --}}
<x-desktop-table
    :headers="$headers ?? [
        'البنر الإعلاني',
        'موضع العرض',
        'تاريخ البداية',
        'تاريخ الانتهاء',
        'مرات الظهور',
        'النقرات',
        'الحالة',
        'الإجراءات'
    ]"
    empty-message="لا توجد بنرات إعلانية مطابقة للفلاتر."
>

    @forelse($banners as $banner)

        <tr
            class="border-b border-slate-100 transition hover:bg-slate-50/80"
            data-banner-row="{{ $banner->id }}"
        >

            {{-- Banner --}}
            <td class="px-4 py-4">
                <div class="flex items-center gap-3">

                    <img
                        src="{{ $getBannerImage($banner) }}"
                        alt="{{ $banner->image_alt_text ?: $banner->title }}"
                        class="h-14 w-24 shrink-0 rounded-lg border border-slate-200 bg-slate-50 object-cover"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                        onerror="this.onerror=null;this.src='{{ asset('images/placeholder-banner.webp') }}';"
                    >

                    <div class="min-w-0">
                        <p class="max-w-[220px] truncate font-bold text-slate-800">
                            {{ $banner->title }}
                        </p>

                        @if($banner->subtitle)
                            <p class="mt-1 max-w-[220px] truncate text-xs text-slate-500">
                                {{ $banner->subtitle }}
                            </p>
                        @endif
                    </div>

                </div>
            </td>

            {{-- Placement --}}
            <td class="px-4 py-4">
                <span class="inline-flex rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                    {{ $placementLabels[$banner->placement] ?? $banner->placement }}
                </span>
            </td>

            {{-- Starts --}}
            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">
                {{ $banner->starts_at?->format('Y-m-d') ?? 'غير محدد' }}
            </td>

            {{-- Expires --}}
            <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">
                {{ $banner->expires_at?->format('Y-m-d') ?? 'غير محدد' }}
            </td>

            {{-- Impressions --}}
            <td class="px-4 py-4 text-sm font-semibold text-slate-700">
                {{ number_format($banner->impressions_count ?? 0) }}
            </td>

            {{-- Clicks --}}
            <td class="px-4 py-4 text-sm font-semibold text-slate-700">
                {{ number_format($banner->clicks_count ?? 0) }}
            </td>

            {{-- Status --}}
            <td class="px-4 py-4">
                @if($banner->is_active)
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        نشط
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                        معطل
                    </span>
                @endif
            </td>

            {{-- Actions --}}
            <td class="px-4 py-4">
                <div class="flex items-center gap-1">

                    {{-- Statistics --}}
                    <a
                        href="{{ route('admin.banners.stats', $banner) }}"
                        title="الإحصائيات"
                        class="flex h-9 w-9 items-center justify-center rounded-lg text-cyan-600 transition hover:bg-cyan-50"
                    >
                        <i class="fas fa-chart-line"></i>
                    </a>

                    {{-- Edit --}}
                    <a
                        href="{{ route('admin.banners.edit', $banner) }}"
                        title="تعديل"
                        class="flex h-9 w-9 items-center justify-center rounded-lg text-indigo-600 transition hover:bg-indigo-50"
                    >
                        <i class="fas fa-pen"></i>
                    </a>

                    {{-- Toggle --}}
                    <button
                        type="button"
                        data-banner-toggle="{{ $banner->id }}"
                        title="{{ $banner->is_active ? 'تعطيل' : 'تفعيل' }}"
                        class="banner-action flex h-9 w-9 items-center justify-center rounded-lg transition
                            {{ $banner->is_active
                                ? 'text-amber-600 hover:bg-amber-50'
                                : 'text-emerald-600 hover:bg-emerald-50' }}"
                    >
                        <i class="fas {{ $banner->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                    </button>

                    {{-- Delete --}}
                    <button
                        type="button"
                        data-banner-delete="{{ $banner->id }}"
                        title="حذف"
                        class="banner-action flex h-9 w-9 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-50"
                    >
                        <i class="fas fa-trash"></i>
                    </button>

                </div>
            </td>

        </tr>

    @empty

        <tr>
            <td colspan="8" class="py-12 text-center text-sm text-slate-500">
                <div class="flex flex-col items-center gap-3">
                    <i class="fas fa-images text-3xl text-slate-300"></i>
                    <span>لا توجد بنرات إعلانية مطابقة للفلاتر.</span>
                </div>
            </td>
        </tr>

    @endforelse

    {{-- Mobile Cards --}}
    <x-slot:mobile>

        <div class="space-y-3 p-3">

            @forelse($banners as $banner)

                <div
                    class="rounded-xl border border-slate-200 bg-white p-3"
                    data-banner-row="{{ $banner->id }}"
                >

                    <div class="flex gap-3">

                        <img
                            src="{{ $getBannerImage($banner) }}"
                            alt="{{ $banner->image_alt_text ?: $banner->title }}"
                            class="h-20 w-28 shrink-0 rounded-lg border border-slate-200 bg-slate-50 object-cover"
                            loading="lazy"
                            decoding="async"
                            onerror="this.onerror=null;this.src='{{ asset('images/placeholder-banner.webp') }}';"
                        >

                        <div class="min-w-0 flex-1">

                            <h3 class="truncate font-bold text-slate-800">
                                {{ $banner->title }}
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                {{ $placementLabels[$banner->placement] ?? $banner->placement }}
                            </p>

                            <div class="mt-2">
                                @if($banner->is_active)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">
                                        نشط
                                    </span>
                                @else
                                    <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700">
                                        معطل
                                    </span>
                                @endif
                            </div>

                        </div>

                    </div>

                    {{-- Statistics --}}
                    <div class="mt-3 grid grid-cols-2 gap-2">

                        <div class="rounded-lg bg-slate-50 p-2">
                            <p class="text-xs text-slate-500">مرات الظهور</p>
                            <p class="mt-1 font-bold text-slate-800">
                                {{ number_format($banner->impressions_count ?? 0) }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-slate-50 p-2">
                            <p class="text-xs text-slate-500">النقرات</p>
                            <p class="mt-1 font-bold text-slate-800">
                                {{ number_format($banner->clicks_count ?? 0) }}
                            </p>
                        </div>

                    </div>

                    {{-- Mobile Actions --}}
                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">

                        <a
                            href="{{ route('admin.banners.stats', $banner) }}"
                            class="inline-flex min-h-[40px] flex-1 items-center justify-center gap-2 rounded-lg bg-cyan-50 px-3 text-xs font-bold text-cyan-700"
                        >
                            <i class="fas fa-chart-line"></i>
                            الإحصائيات
                        </a>

                        <a
                            href="{{ route('admin.banners.edit', $banner) }}"
                            class="inline-flex min-h-[40px] flex-1 items-center justify-center gap-2 rounded-lg bg-indigo-50 px-3 text-xs font-bold text-indigo-700"
                        >
                            <i class="fas fa-pen"></i>
                            تعديل
                        </a>

                        <button
                            type="button"
                            data-banner-toggle="{{ $banner->id }}"
                            class="banner-action inline-flex min-h-[40px] flex-1 items-center justify-center gap-2 rounded-lg bg-amber-50 px-3 text-xs font-bold text-amber-700"
                        >
                            <i class="fas {{ $banner->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                            {{ $banner->is_active ? 'تعطيل' : 'تفعيل' }}
                        </button>

                        <button
                            type="button"
                            data-banner-delete="{{ $banner->id }}"
                            class="banner-action inline-flex min-h-[40px] flex-1 items-center justify-center gap-2 rounded-lg bg-rose-50 px-3 text-xs font-bold text-rose-700"
                        >
                            <i class="fas fa-trash"></i>
                            حذف
                        </button>

                    </div>

                </div>

            @empty

                <div class="py-10 text-center text-sm text-slate-500">
                    <i class="fas fa-images mb-3 block text-3xl text-slate-300"></i>
                    لا توجد بنرات إعلانية.
                </div>

            @endforelse

        </div>

    </x-slot:mobile>

</x-desktop-table>

{{-- Pagination --}}
@if($banners->hasPages())
    <div class="pagination-container border-t border-slate-100 bg-slate-50/50 p-4">
        {{ $banners->links() }}
    </div>
@endif

</div>