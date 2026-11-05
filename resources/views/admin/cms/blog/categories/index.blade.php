@extends('layouts.admin')

@section('title', 'تصنيفات المدونة')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">تصنيفات المدونة</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategory">تصنيف جديد</button>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table">
            <thead class="table-light">
                <tr><th>الاسم</th><th>Slug</th><th>الحالة</th><th>إجراءات</th></tr>
            </thead>
            <tbody>
                @foreach($categories as $cat)
                <tr>
                    <td>{{ $cat->name }}</td>
                    <td>{{ $cat->slug }}</td>
                    <td>{!! $cat->is_active ? '<span class="badge bg-success">نشط</span>' : '<span class="badge bg-secondary">معطل</span>' !!}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editCategory{{ $cat->id }}">تعديل</button>
                        <form action="{{ route('admin.cms.blog.categories.destroy', $cat) }}" method="POST" class="d-inline">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">حذف</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $categories->links() }}
    </div>
</div>

<!-- Modal Add -->
<div class="modal fade" id="addCategory">
    <div class="modal-dialog">
        <form class="modal-content" action="{{ route('admin.cms.blog.categories.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5>تصنيف جديد</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="text" name="name" class="form-control mb-2" placeholder="اسم التصنيف" required>
                <textarea name="description" class="form-control" placeholder="الوصف"></textarea>
                <input type="number" name="position" class="form-control mt-2" placeholder="الترتيب">
            </div>
            <div class="modal-footer"><button class="btn btn-primary">حفظ</button></div>
        </form>
    </div>
</div>
@endsection