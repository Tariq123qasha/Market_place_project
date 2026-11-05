@extends('layouts.admin')

@section('title', 'إدارة الصفحات')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">إدارة الصفحات</h1>
    <a href="{{ route('admin.cms.pages.create') }}" class="btn btn-primary">
        <i class="fas fa-plus ml-1"></i> صفحة جديدة
    </a>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>العنوان</th>
                        <th>Slug</th>
                        <th>الحالة</th>
                        <th>تاريخ النشر</th>
                        <th>النوع</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pages as $page)
                    <tr>
                        <td>{{ $pages->firstItem() + $loop->index }}</td>
                        <td>
                            <strong>{{ $page->title }}</strong>
                            @if($page->is_system_page)
                                <span class="badge bg-info ms-1">إلزامية</span>
                            @endif
                        </td>
                        <td><code>{{ $page->slug }}</code></td>
                        <td>
                            @switch($page->status)
                                @case('published')
                                    <span class="badge bg-success">منشورة</span>
                                    @break
                                @case('draft')
                                    <span class="badge bg-warning text-dark">مسودة</span>
                                    @break
                                @case('archived')
                                    <span class="badge bg-secondary">مؤرشفة</span>
                                    @break
                            @endswitch
                        </td>
                        <td>{{ $page->published_at ? $page->published_at->format('Y-m-d H:i') : '-' }}</td>
                        <td>{{ $page->template ?? 'افتراضي' }}</td>
                        <td>
                            <a href="{{ route('admin.cms.pages.edit', $page) }}" class="btn btn-sm btn-outline-warning">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('admin.cms.pages.destroy', $page) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذه الصفحة؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" @if($page->is_system_page) disabled title="لا يمكن حذف صفحة إلزامية" @endif>
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-file-alt fa-2x mb-2 d-block"></i>
                            لا توجد صفحات بعد
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-center">
            {{ $pages->links() }}
        </div>
    </div>
</div>
@endsection