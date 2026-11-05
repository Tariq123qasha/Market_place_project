@extends('layouts.admin')

@section('title', 'إنشاء قائمة')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">قائمة جديدة</h1>
    <a href="{{ route('admin.cms.menus.index') }}" class="btn btn-outline-secondary">رجوع</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('admin.cms.menus.store') }}" method="POST">
            @csrf
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">اسم القائمة <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="القائمة الرئيسية" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">الكود (Code) <span class="text-danger">*</span></label>
                        <input type="text" name="code" value="{{ old('code') }}" class="form-control" placeholder="header / footer / sidebar" required>
                    </div>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">الوصف</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
            </div>
            <div class="form-check form-switch mb-3">
                <input type="checkbox" name="is_active" value="1" class="form-check-input" id="active" checked>
                <label class="form-check-label" for="active">نشطة</label>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save ml-1"></i> حفظ القائمة
            </button>
        </form>
    </div>
</div>
@endsection