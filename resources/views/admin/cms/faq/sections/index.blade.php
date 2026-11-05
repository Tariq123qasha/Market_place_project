@extends('layouts.admin')

@section('title', 'أقسام الأسئلة الشائعة')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">الأقسام</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSection">قسم جديد</button>
</div>

<table class="table">
    <thead class="table-light">
        <tr><th>الاسم</th><th>الأسئلة</th><th>الحالة</th><th>إجراءات</th></tr>
    </thead>
    <tbody>
        @foreach($sections as $section)
        <tr>
            <td>{{ $section->name }}</td>
            <td>{{ $section->faqs_count }}</td>
            <td>{!! $section->is_active ? '<span class="badge bg-success">نشط</span>' : '<span class="badge bg-secondary">معطل</span>' !!}</td>
            <td>
                <a href="{{ route('admin.cms.faq.index', $section) }}" class="btn btn-sm btn-outline-info">الأسئلة</a>
                <form action="{{ route('admin.cms.faq.sections.destroy', $section) }}" method="POST" class="d-inline">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">حذف</button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

<!-- Modal -->
<div class="modal fade" id="addSection">
    <div class="modal-dialog">
        <form class="modal-content" action="{{ route('admin.cms.faq.sections.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5>قسم جديد</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="text" name="name" class="form-control mb-2" placeholder="اسم القسم" required>
                <input type="text" name="icon_class" class="form-control mb-2" placeholder="أيقونة (اختياري)">
                <input type="number" name="position" class="form-control" placeholder="الترتيب">
            </div>
            <div class="modal-footer"><button class="btn btn-primary">حفظ</button></div>
        </form>
    </div>
</div>
@endsection