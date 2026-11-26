@php
    $headers = ['العنوان', 'الجمهور', 'القنوات', 'المستلمون', 'أُرسل / قُرِئ', 'الحالة', 'إجراءات'];
    $statusMap = [
        'draft'     => ['label' => 'مسودة', 'color' => 'slate', 'icon' => 'fa-file-alt'],
        'scheduled' => ['label' => 'مجدول', 'color' => 'blue', 'icon' => 'fa-clock'],
        'sending'   => ['label' => 'قيد الإرسال', 'color' => 'amber', 'icon' => 'fa-spinner'],
        'sent'      => ['label' => 'مُرسَل', 'color' => 'emerald', 'icon' => 'fa-check-circle'],
        'failed'    => ['label' => 'فشل', 'color' => 'rose', 'icon' => 'fa-times-circle'],
    ];
@endphp

<x-desktop-table :headers="$headers" loading-state="loadingTable" empty-message="لا توجد إشعارات جماعية مطابقة">
    @foreach($bulkNotifications as $bulk)
        @php
            $st = $statusMap[$bulk->status] ?? $statusMap['draft'];
            $readRate = ($bulk->sent_count > 0 && $bulk->read_count) ? round(($bulk->read_count / $bulk->sent_count) * 100, 1) : 0;
        @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors">
            <td class="px-4 py-3.5">
                <p class="font-bold text-slate-900 text-sm truncate max-w-[200px]">{{ $bulk->title }}</p>
                <p class="text-[10px] text-slate-500 truncate max-w-[200px]">{{ $bulk->body }}</p>
            </td>
            <td class="px-4 py-3.5 text-xs text-slate-700">
                {{ match($bulk->target_audience) {
                    'all_customers' => 'كل العملاء', 'all_branches' => 'كل الفروع', 'all_users' => 'الجميع',
                    'active_customers' => 'العملاء النشطون', 'specific_segment' => 'فئة مخصصة', 'specific_users' => 'مستخدمون محددون', default => $bulk->target_audience
                } }}
            </td>
            <td class="px-4 py-3.5 text-xs text-slate-700">
                {{ implode('، ', array_map(fn($c) => ['in_app'=>'داخل المنصة','email'=>'البريد','sms'=>'SMS','push'=>'Push'][$c] ?? $c, (array)$bulk->channels)) ?: '—' }}
            </td>
            <td class="px-4 py-3.5 text-center font-bold text-slate-800 text-sm tabular-nums">{{ number_format($bulk->total_recipients ?? 0) }}</td>
            <td class="px-4 py-3.5 text-center text-sm tabular-nums">
                {{ number_format($bulk->sent_count ?? 0) }} @if($bulk->read_count) <span class="text-emerald-600">({{ $readRate }}%)</span> @endif
            </td>
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-{{ $st['color'] }}-100 text-{{ $st['color'] }}-700 rounded-full text-[10px] font-bold">
                    <i class="fas {{ $st['icon'] }} {{ $bulk->status === 'sending' ? 'fa-spin' : '' }}"></i> {{ $st['label'] }}
                </span>
            </td>
            <td class="px-4 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('admin.notifications.show', $bulk) }}" class="w-8 h-8 inline-flex items-center justify-center bg-indigo-50 text-indigo-700 rounded-lg"><i class="fas fa-eye text-[10px]"></i></a>
                    @if(in_array($bulk->status, ['draft', 'scheduled']))
                        <button type="button" onclick="event.preventDefault(); NotificationActions.action({{ $bulk->id }}, @js(route('admin.notifications.send', $bulk)), 'POST', 'إرسال الآن؟')" class="w-8 h-8 inline-flex items-center justify-center bg-emerald-50 text-emerald-700 rounded-lg"><i class="fas fa-paper-plane text-[10px]"></i></button>
                    @endif
                    @if($bulk->status === 'scheduled')
                        <button type="button" onclick="event.preventDefault(); NotificationActions.action({{ $bulk->id }}, @js(route('admin.notifications.cancel', $bulk)), 'POST', 'إلغاء الجدولة؟')" class="w-8 h-8 inline-flex items-center justify-center bg-amber-50 text-amber-700 rounded-lg"><i class="fas fa-times text-[10px]"></i></button>
                    @endif
                    @if($bulk->status !== 'sending')
                        <button type="button" onclick="event.preventDefault(); NotificationActions.action({{ $bulk->id }}, @js(route('admin.notifications.destroy', $bulk)), 'DELETE', 'حذف الإشعار؟')" class="w-8 h-8 inline-flex items-center justify-center bg-rose-50 text-rose-700 rounded-lg"><i class="fas fa-trash text-[10px]"></i></button>
                    @endif
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($bulkNotifications as $bulk)
            @php $st = $statusMap[$bulk->status] ?? $statusMap['draft']; @endphp
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($bulk->title) . '&background=e0e7ff&color=4f46e5'"
                :title="$bulk->title"
                :subtitle="$bulk->body"
                :status-color="$st['color']"
                :status-label="$st['label']"
                type-color="indigo"
                type-label="إشعار جماعي"
                :url="route('admin.notifications.show', $bulk)"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">المستلمون</p>
                        <p class="font-bold text-slate-800 text-xs">{{ number_format($bulk->total_recipients ?? 0) }}</p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">أُرسل / قُرِئ</p>
                        <p class="font-bold text-slate-800 text-xs">{{ number_format($bulk->sent_count ?? 0) }} / {{ number_format($bulk->read_count ?? 0) }}</p>
                    </div>
                </div>
                <x-slot:actions>
                    @if(in_array($bulk->status, ['draft', 'scheduled']))
                        <button type="button" onclick="NotificationActions.action({{ $bulk->id }}, @js(route('admin.notifications.send', $bulk)), 'POST', 'إرسال الآن؟')" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-emerald-50 text-emerald-700 font-bold text-xs rounded-xl"><i class="fas fa-paper-plane text-[10px] me-1"></i> إرسال</button>
                    @endif
                    <button type="button" onclick="NotificationActions.action({{ $bulk->id }}, @js(route('admin.notifications.destroy', $bulk)), 'DELETE', 'حذف؟')" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl"><i class="fas fa-trash text-xs"></i></button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

<x-pagination :paginator="$bulkNotifications" />