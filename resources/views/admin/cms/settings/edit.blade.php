@extends('layouts.admin')

@section('title', 'إعدادات المنصة')

@section('content')
<h1 class="h3 mb-4">إعدادات المنصة</h1>

<form action="{{ route('admin.cms.settings.update') }}" method="POST">
    @csrf @method('PUT')
    @foreach($settings as $group => $items)
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-light"><strong>{{ $group }}</strong></div>
        <div class="card-body">
            @foreach($items as $setting)
            <div class="mb-3">
                <label class="form-label">{{ $setting->key }}</label>
                @if($setting->type === 'textarea')
                    <textarea name="{{ $setting->key }}" class="form-control" rows="3">{{ $setting->value }}</textarea>
                @elseif($setting->type === 'boolean')
                    <select name="{{ $setting->key }}" class="form-select">
                        <option value="1" @selected($setting->value == '1')>نعم</option>
                        <option value="0" @selected($setting->value == '0')>لا</option>
                    </select>
                @else
                    <input type="text" name="{{ $setting->key }}" value="{{ $setting->value }}" class="form-control">
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endforeach
    <button class="btn btn-success">
        <i class="fas fa-save ml-1"></i> حفظ الإعدادات
    </button>
</form>
@endsection