@extends('layouts.admin')

@section('title', 'إدارة القوائم')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">القوائم</h1>
    <a href="{{ route('admin.cms.menus.create') }}" class="btn btn-primary">
        <i class="fas fa-plus ml-1"></i> قائمة جديدة
    </a>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row">
    @forelse($menus as $menu)
    <div class="col-md-6 col-lg-4 mb-3">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="card-title mb-0">{{ $menu->name }}</h5>
                    @if($menu->is_active)
                        <span class="badge bg-success">نشطة</span>
                    @else
                        <span class="badge bg-secondary">معطلة</span>
                    @endif
                </div>
                <p class="text-muted small mb-2"><code>{{ $menu->code }}</code></p>
                <p class="text-muted small">{{ $menu->description }}</p>
                <p class="small mb-3">عدد العناصر: <strong>{{ $menu->items->count() }}</strong></p>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.cms.menus.edit', $menu) }}" class="btn btn-sm btn-outline-warning">
                        <i class="fas fa-edit"></i> تعديل
                    </a>
                    @if(!in_array($menu->code, ['header', 'footer']))
                    <form action="{{ route('admin.cms.menus.destroy', $menu) }}" method="POST" onsubmit="return confirm('هل أنت متأكد؟')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i> حذف</button>
                    </form>
                    @else
                    <span class="badge bg-info">أساسية</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-list fa-3x mb-3 d-block"></i>
            لا توجد قوائم. ابدأ بإنشاء القائمة الرئيسية (header) وقائمة الفوتر (footer).
        </div>
    </div>
    @endforelse
</div>
@endsection