@props([
    'headers' => [], 
    'emptyMessage' => 'لا توجد بيانات مطابقة.',
    'loadingState' => null,       // ✅ اسم متغير Alpine للتحميل (اختياري)
])

@php
    $hasRows   = trim((string) $slot) !== '';
    $hasMobile = trim((string) ($mobile ?? '')) !== '';
    $colspan   = count($headers) ?: 1;
@endphp

<div class="relative">
    
    {{-- ═══ Loader (يظهر فقط إذا تم تمرير loadingState) ═══ --}}
    @if($loadingState)
        <x-loading-overlay :show="$loadingState" />
    @endif

    {{-- ═══ Desktop Table ═══ --}}
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    @foreach($headers as $header)
                        <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            {{ $header }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @if($hasRows)
                    {{ $slot }}
                @else
                    <tr>
                        <td colspan="{{ $colspan }}" class="p-12 text-center">
                            <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                                <i class="fas fa-inbox text-slate-400 text-xl"></i>
                            </div>
                            <p class="text-slate-700 font-bold text-sm">{{ $emptyMessage }}</p>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    {{-- ═══ Mobile Cards ═══ --}}
    @if($hasMobile)
        <div class="lg:hidden divide-y divide-slate-100">
            {{ $mobile }}
        </div>
    @elseif(!$hasRows)
        <div class="lg:hidden p-8 text-center">
            <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                <i class="fas fa-inbox text-slate-400 text-xl"></i>
            </div>
            <p class="text-slate-700 font-bold text-sm">{{ $emptyMessage }}</p>
        </div>
    @endif
</div>