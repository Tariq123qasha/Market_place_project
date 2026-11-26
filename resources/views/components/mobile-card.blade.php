@props([
    'image' => '',
    'title' => '',
    'subtitle' => '',
    'statusColor' => 'emerald',
    'statusLabel' => 'نشط',
    'typeColor' => 'cyan',
    'typeLabel' => 'عميل',
    'id' => null
])

<div class="p-4 space-y-3" id="{{ $id }}">
    {{-- الرأس: الصورة والاسم والإيميل وشارة الحالة --}}
    <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
            <img src="{{ $image }}" class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0" decoding="async" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($title) }}&background=6366f1&color=fff';">
            <div class="min-w-0 flex-1">
                <a href="{{ $url ?? '#' }}" class="font-bold text-slate-900 text-sm truncate block hover:text-indigo-600 transition">{{ $title }}</a>
                <p class="text-[10px] text-slate-500 truncate mt-0.5" dir="ltr">{{ $subtitle }}</p>
            </div>
        </div>
        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold rounded-full border border-{{ $statusColor }}-200 bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700 shrink-0">
            <span class="w-1 h-1 rounded-full bg-{{ $statusColor }}-500"></span>
            <span>{{ $statusLabel }}</span>
        </span>
    </div>
    
    {{-- شارة النوع --}}
    <div class="flex items-center justify-between gap-2">
        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 bg-{{ $typeColor }}-100 text-{{ $typeColor }}-700 rounded-md text-[10px] font-bold">{{ $typeLabel }}</span>
    </div>

    {{-- فتحة البيانات (تظهر فقط إذا تم تمرير بيانات) --}}
    @if(!$slot->isEmpty())
        <div class="pt-1">
            {{ $slot }}
        </div>
    @endif

    {{-- فتحة الأزرار (تظهر فقط إذا تم تمرير أزرار) --}}
    @if(isset($actions))
        <div class="flex items-center gap-1.5 pt-2">
            {{ $actions }}
        </div>
    @endif
</div>