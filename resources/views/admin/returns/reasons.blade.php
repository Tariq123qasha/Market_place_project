@extends('layouts.app')

@section('title', 'أسباب الإرجاع')

@section('content')
<div class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">أسباب الإرجاع</h1>

        <a href="{{ route('admin.returns.reasons.create') }}" class="px-5 py-2 bg-indigo-600 text-white rounded-xl">إضافة سبب</a>

        <div class="bg-white rounded-2xl border overflow-hidden mt-4">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-right">السبب</th>
                        <th class="px-4 py-3 text-right">الفئة</th>
                        <th class="px-4 py-3 text-right">الحالة</th>
                        <th class="px-4 py-3 text-right">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reasons as $reason)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $reason->reason_ar }}</td>
                        <td class="px-4 py-3">{{ $reason->category }}</td>
                        <td class="px-4 py-3">
                            @if($reason->is_active)
                                <span class="text-green-600">نشط</span>
                            @else
                                <span class="text-gray-400">معطل</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.returns.reasons.edit', $reason) }}" class="text-indigo-600 hover:underline">تعديل</a>
                            <form action="{{ route('admin.returns.reasons.toggle', $reason) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="text-orange-600 hover:underline">
                                    {{ $reason->is_active ? 'تعطيل' : 'تفعيل' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $reasons->links() }}
        </div>
    </div>
</div>
@endsection