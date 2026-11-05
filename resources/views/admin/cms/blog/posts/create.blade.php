@extends('layouts.admin')

@section('title', 'مقال جديد')

@section('content')
<h1 class="h3 mb-4">مقال جديد</h1>

<form action="{{ route('admin.cms.blog.posts.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row">
        <div class="col-md-8">
            <div class="mb-3">
                <label class="form-label">العنوان</label>
                <input type="text" name="title" value="{{ old('title') }}" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">المحتوى</label>
                <textarea name="content" id="editor" class="form-control" rows="15" required>{{ old('content') }}</textarea>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label">التصنيف</label>
                <select name="category_id" class="form-select">
                    <option value="">بدون</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">الوسوم</label>
                <select name="tags[]" multiple class="form-select" size="5">
                    @foreach($tags as $tag)
                    <option value="{{ $tag->id }}">{{ $tag->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">الحالة</label>
                <select name="status" class="form-select">
                    <option value="draft">مسودة</option>
                    <option value="published">منشورة</option>
                    <option value="archived">مؤرشفة</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">الصورة الرئيسية</label>
                <input type="file" name="featured_image" class="form-control">
            </div>
            <div class="form-check form-switch mb-2">
                <input type="checkbox" name="is_featured" value="1" class="form-check-input" id="featured">
                <label class="form-check-label" for="featured">مقال مميز</label>
            </div>
            <div class="mb-3">
                <label class="form-label">Meta Title</label>
                <input type="text" name="meta_title" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Meta Description</label>
                <textarea name="meta_description" class="form-control" rows="2"></textarea>
            </div>
            <button class="btn btn-primary">حفظ</button>
        </div>
    </div>
</form>

@push('scripts')
<script src="https://cdn.ckeditor.com/4.22.1/full/ckeditor.js"></script>
<script>CKEDITOR.replace('editor', {language: 'ar'});</script>
@endpush
@endsection