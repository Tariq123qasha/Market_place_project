@extends('layouts.admin')

@section('title', 'مكتبة الوسائط')

@section('content')
<h1 class="h3 mb-4">مكتبة الوسائط</h1>

<form action="{{ route('admin.cms.media.upload') }}" method="POST" enctype="multipart/form-data" class="mb-4">
    @csrf
    <div class="input-group">
        <input type="file" name="files[]" class="form-control" multiple required>
        <input type="text" name="folder" class="form-control" placeholder="المجلد (اختياري)">
        <button class="btn btn-primary">رفع</button>
    </div>
</form>

<div class="row">
    @forelse($media as $file)
    <div class="col-md-2 col-6 mb-3">
        <div class="card shadow-sm">
            @if(str_starts_with($file->mime_type, 'image/'))
                <img src="{{ $file->file_path }}" class="card-img-top" style="height:100px;object-fit:cover;" alt="{{ $file->alt_text }}">
            @else
                <div class="text-center py-4"><i class="fas fa-file fa-3x text-secondary"></i></div>
            @endif
            <div class="card-body p-2">
                <small class="d-block text-truncate">{{ $file->original_name }}</small>
                <small class="text-muted">{{ number_format($file->size / 1024, 1) }} KB</small>
                <form action="{{ route('admin.cms.media.destroy', $file) }}" method="POST" class="mt-1">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger w-100">حذف</button>
                </form>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="alert alert-info">لا توجد ملفات</div></div>
    @endforelse
</div>
{{ $media->links() }}
@endsection