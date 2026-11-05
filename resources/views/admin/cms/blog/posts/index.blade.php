@extends('layouts.admin')

@section('title', 'المقالات')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">المقالات</h1>
    <a href="{{ route('admin.cms.blog.posts.create') }}" class="btn btn-primary">
        <i class="fas fa-plus ml-1"></i> مقال جديد
    </a>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card shadow-sm">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="بحث...">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">كل الحالات</option>
                    <option value="draft" @selected(request('status') === 'draft')>مسودة</option>
                    <option value="published" @selected(request('status') === 'published')>منشورة</option>
                    <option value="archived" @selected(request('status') === 'archived')>مؤرشفة</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary">تصفية</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>العنوان</th>
                        <th>التصنيف</th>
                        <th>الحالة</th>
                        <th>مميز</th>
                        <th>المشاهدات</th>
                        <th>تاريخ النشر</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($posts as $post)
                    <tr>
                        <td>{{ $post->title }}</td>
                        <td>{{ $post->category?->name ?? '-' }}</td>
                        <td>
                            @if($post->status === 'published')
                                <span class="badge bg-success">منشور</span>
                            @elseif($post->status === 'draft')
                                <span class="badge bg-warning">مسودة</span>
                            @else
                                <span class="badge bg-secondary">مؤرشف</span>
                            @endif
                        </td>
                        <td>
                            @if($post->is_featured) <span class="text-warning">⭐</span> @else - @endif
                        </td>
                        <td>{{ $post->views_count }}</td>
                        <td>{{ $post->published_at?->format('Y-m-d') ?? '-' }}</td>
                        <td>
                            <a href="{{ route('admin.cms.blog.posts.edit', $post) }}" class="btn btn-sm btn-outline-warning">تعديل</a>
                            <form action="{{ route('admin.cms.blog.posts.destroy', $post) }}" method="POST" class="d-inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('حذف؟')">حذف</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">لا توجد مقالات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $posts->links() }}
    </div>
</div>
@endsection