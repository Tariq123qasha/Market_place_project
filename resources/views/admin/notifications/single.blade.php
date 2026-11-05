@extends('layouts.app')

@section('title', 'تفاصيل الإشعار')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-6">
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 to-white flex items-center justify-between">
            <h1 class="font-bold text-slate-900">تفاصيل الإشعار الفردي</h1>
            <a href="{{ route('admin.notifications.index') }}" class="text-xs text-indigo-600 hover:underline">
                <i class="fas fa-arrow-right text-[10px]"></i> العودة
            </a>
        </div>

        <div class="p-5 space-y-4">
            <div>
                <p class="text-[11px] text-slate-500 font-bold mb-1">العنوان</p>
                <p class="font-bold text-slate-900">{{ data_get($notification->data, 'title', '—') }}</p>
            </div>

            <div>
                <p class="text-[11px] text-slate-500 font-bold mb-1">النص</p>
                <p class="text-sm text-slate-700">{!! nl2br(e(data_get($notification->data, 'body', '—'))) !!}</p>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-100">
                <div>
                    <p class="text-[11px] text-slate-500 font-bold mb-1">المستخدم</p>
                    <p class="text-sm text-slate-800">{{ $user?->full_name ?? 'مستخدم #' . $notification->notifiable_id }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-slate-500 font-bold mb-1">التاريخ</p>
                    <p class="text-sm text-slate-800">{{ \Carbon\Carbon::parse($notification->created_at)->format('d/m/Y H:i') }}</p>
                </div>
            </div>

            @if(data_get($notification->data, 'action_url'))
            <div>
                <p class="text-[11px] text-slate-500 font-bold mb-1">رابط الإجراء</p>
                <a href="{{ data_get($notification->data, 'action_url') }}" target="_blank"
                   class="text-sm text-indigo-600 hover:underline break-all">
                    {{ data_get($notification->data, 'action_url') }}
                </a>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection