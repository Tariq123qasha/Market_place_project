@extends('layouts.admin')

@section('title', 'تعديل قائمة')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">تعديل: {{ $menu->name }}</h1>
    <a href="{{ route('admin.cms.menus.index') }}" class="btn btn-outline-secondary">رجوع</a>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-light"><strong>بيانات القائمة</strong></div>
            <div class="card-body">
                <form action="{{ route('admin.cms.menus.update', $menu) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">الاسم</label>
                        <input type="text" name="name" value="{{ $menu->name }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الكود</label>
                        <input type="text" name="code" value="{{ $menu->code }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوصف</label>
                        <textarea name="description" class="form-control" rows="2">{{ $menu->description }}</textarea>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input type="checkbox" name="is_active" value="1" class="form-check-input" id="active" @checked($menu->is_active)>
                        <label class="form-check-label" for="active">نشطة</label>
                    </div>
                    <button class="btn btn-primary btn-sm">تحديث</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-light"><strong>إضافة عنصر جديد</strong></div>
            <div class="card-body">
                <form action="{{ route('admin.cms.menus.items.store', $menu) }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">النوع</label>
                        <select name="type" class="form-select" id="itemType">
                            <option value="link">رابط</option>
                            <option value="page">صفحة</option>
                            <option value="category">تصنيف</option>
                            <option value="brand">علامة تجارية</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">العنوان</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-2" id="urlField">
                        <label class="form-label">الرابط</label>
                        <input type="text" name="url" class="form-control" placeholder="https://...">
                    </div>
                    <div class="mb-2" id="referenceField" style="display:none;">
                        <label class="form-label">اختر المرجع</label>
                        <select name="reference_id" class="form-select">
                            <option value="">-- اختر --</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">العنصر الأب</label>
                        <select name="parent_id" class="form-select">
                            <option value="">بدون</option>
                            @foreach($menu->items->whereNull('parent_id') as $item)
                            <option value="{{ $item->id }}">{{ $item->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">الترتيب</label>
                        <input type="number" name="position" value="0" class="form-control" min="0">
                    </div>
                    <button class="btn btn-success btn-sm w-100">إضافة</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-light"><strong>عناصر القائمة</strong></div>
            <div class="card-body">
                <ul class="list-group">
                    @forelse($menu->items->whereNull('parent_id') as $item)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $item->title }}</strong>
                                <span class="badge bg-secondary ms-1">{{ $item->type }}</span>
                                @if(!$item->is_active) <span class="badge bg-warning">معطل</span> @endif
                            </div>
                            <div>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteItem({{ $item->id }})">حذف</button>
                            </div>
                        </div>
                        @if($item->children->isNotEmpty())
                        <ul class="list-group ms-4 mt-2">
                            @foreach($item->children as $child)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ $child->title }}</span>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteItem({{ $child->id }})">حذف</button>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </li>
                    @empty
                    <li class="list-group-item text-center text-muted">لا توجد عناصر</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<form id="deleteItemForm" method="POST" style="display:none;">
    @csrf @method('DELETE')
</form>

@push('scripts')
<script>
function deleteItem(id) {
    if (confirm('حذف هذا العنصر؟')) {
        const form = document.getElementById('deleteItemForm');
        form.action = `/admin/cms/menus/items/${id}`;
        form.submit();
    }
}

document.getElementById('itemType').addEventListener('change', function() {
    const type = this.value;
    document.getElementById('urlField').style.display = type === 'link' ? 'block' : 'none';
    document.getElementById('referenceField').style.display = type !== 'link' ? 'block' : 'none';
});
</script>
@endpush
@endsection