@extends('layouts.admin')

@section('title', 'تعديل صفحة')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">تعديل: {{ $page->title }}</h1>
    <a href="{{ route('admin.cms.pages.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-right ml-1"></i> رجوع
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('admin.cms.pages.update', $page) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">عنوان الصفحة <span class="text-danger">*</span></label>
                        <input type="text" name="title" value="{{ old('title', $page->title) }}" class="form-control @error('title') is-invalid @enderror" required>
                        @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <input type="text" name="slug" value="{{ old('slug', $page->slug) }}" class="form-control @error('slug') is-invalid @enderror">
                        @error('slug')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">المحتوى</label>
                        <textarea name="content" id="editor" class="form-control" rows="15">{{ old('content', $page->content) }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">الملخص</label>
                        <textarea name="excerpt" class="form-control" rows="3">{{ old('excerpt', $page->excerpt) }}</textarea>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card mb-3">
                        <div class="card-header bg-light"><strong>إعدادات النشر</strong></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">الحالة</label>
                                <select name="status" class="form-select">
                                    <option value="draft" @selected(old('status', $page->status) === 'draft')>مسودة</option>
                                    <option value="published" @selected(old('status', $page->status) === 'published')>منشورة</option>
                                    <option value="archived" @selected(old('status', $page->status) === 'archived')>مؤرشفة</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">القالب</label>
                                <select name="template" class="form-select">
                                    <option value="default" @selected($page->template === 'default')>افتراضي</option>
                                    <option value="full-width" @selected($page->template === 'full-width')>عرض كامل</option>
                                    <option value="sidebar" @selected($page->template === 'sidebar')>مع شريط جانبي</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">الترتيب</label>
                                <input type="number" name="position" value="{{ old('position', $page->position) }}" class="form-control" min="0">
                            </div>
                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_system_page" value="1" class="form-check-input" id="systemPage" @checked(old('is_system_page', $page->is_system_page))>
                                <label class="form-check-label" for="systemPage">صفحة إلزامية</label>
                            </div>
                        </div>
                    </div>

                    @if($page->featured_image)
                    <div class="card mb-3">
                        <div class="card-header bg-light"><strong>الصورة الحالية</strong></div>
                        <div class="card-body text-center">
                            <img src="{{ $page->featured_image }}" alt="Featured" class="img-fluid rounded">
                        </div>
                    </div>
                    @endif

                    <div class="card mb-3">
                        <div class="card-header bg-light"><strong>تغيير الصورة</strong></div>
                        <div class="card-body">
                            <input type="file" name="featured_image" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-light"><strong>SEO</strong></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Meta Title</label>
                                <input type="text" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" class="form-control" maxlength="100">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Meta Description</label>
                                <textarea name="meta_description" class="form-control" rows="3" maxlength="200">{{ old('meta_description', $page->meta_description) }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Meta Keywords</label>
                                <input type="text" name="meta_keywords" value="{{ old('meta_keywords', $page->meta_keywords) }}" class="form-control" maxlength="255">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save ml-1"></i> تحديث الصفحة
                </button>
                <a href="{{ route('admin.cms.pages.index') }}" class="btn btn-outline-secondary">إلغاء</a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://cdn.ckeditor.com/4.22.1/full/ckeditor.js"></script>
<script>
    CKEDITOR.replace('editor', {
        language: 'ar',
        height: 400
    });
</script>
@endpush
@endsection