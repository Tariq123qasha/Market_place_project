@extends('layouts.admin')

@section('title', 'إنشاء صفحة جديدة')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">إنشاء صفحة جديدة</h1>
    <a href="{{ route('admin.cms.pages.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-right ml-1"></i> رجوع
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('admin.cms.pages.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">عنوان الصفحة <span class="text-danger">*</span></label>
                        <input type="text" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" required>
                        @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Slug (يُترك فارغاً للتوليد التلقائي)</label>
                        <input type="text" name="slug" value="{{ old('slug') }}" class="form-control @error('slug') is-invalid @enderror" placeholder="example-page">
                        @error('slug')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">المحتوى</label>
                        <textarea name="content" id="editor" class="form-control @error('content') is-invalid @enderror" rows="15">{{ old('content') }}</textarea>
                        @error('content')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">الملخص (Excerpt)</label>
                        <textarea name="excerpt" class="form-control" rows="3">{{ old('excerpt') }}</textarea>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <strong>إعدادات النشر</strong>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">الحالة</label>
                                <select name="status" class="form-select">
                                    <option value="draft" @selected(old('status') === 'draft')>مسودة</option>
                                    <option value="published" @selected(old('status') === 'published')>منشورة</option>
                                    <option value="archived" @selected(old('status') === 'archived')>مؤرشفة</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">القالب</label>
                                <select name="template" class="form-select">
                                    <option value="default">افتراضي</option>
                                    <option value="full-width">عرض كامل</option>
                                    <option value="sidebar">مع شريط جانبي</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">الترتيب</label>
                                <input type="number" name="position" value="{{ old('position', 0) }}" class="form-control" min="0">
                            </div>

                            <div class="form-check form-switch">
                                <input type="checkbox" name="is_system_page" value="1" class="form-check-input" id="systemPage" @checked(old('is_system_page'))>
                                <label class="form-check-label" for="systemPage">صفحة إلزامية (لا يمكن حذفها)</label>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <strong>الصورة الرئيسية</strong>
                        </div>
                        <div class="card-body">
                            <input type="file" name="featured_image" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-light">
                            <strong>إعدادات SEO</strong>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Meta Title</label>
                                <input type="text" name="meta_title" value="{{ old('meta_title') }}" class="form-control" maxlength="100">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Meta Description</label>
                                <textarea name="meta_description" class="form-control" rows="3" maxlength="200">{{ old('meta_description') }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Meta Keywords</label>
                                <input type="text" name="meta_keywords" value="{{ old('meta_keywords') }}" class="form-control" maxlength="255">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save ml-1"></i> حفظ الصفحة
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
        height: 400,
        filebrowserUploadUrl: "{{ route('admin.cms.media.upload') }}",
        filebrowserUploadMethod: 'form'
    });
</script>
@endpush
@endsection