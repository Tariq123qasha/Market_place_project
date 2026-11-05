@extends('layouts.admin')

@section('title', 'وسوم المدونة')

@section('content')
<h1 class="h3 mb-4">وسوم المدونة</h1>

<form action="{{ route('admin.cms.blog.tags.store') }}" method="POST" class="mb-4">
    @csrf
    <div class="input-group">
        <input type="text" name="name" class="form-control" placeholder="اسم الوسم الجديد" required>
        <button class="btn btn-primary">إضافة</button>
    </div>
</form>

<table class="table">
    <thead class="table-light"><tr><th>الاسم</th><th>Slug</th><th>إجراءات</th></tr></thead>
    <tbody>
        @foreach($tags as $tag)
        <tr>
            <td>{{ $tag->name }}</td>
            <td>{{ $tag->slug }}</td>
            <td>
                <form action="{{ route('admin.cms.blog.tags.destroy', $tag) }}" method="POST">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">حذف</button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
{{ $tags->links() }}
@endsection