@extends('layouts.admin')

@section('title', 'أسئلة: ' . $section->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">أسئلة {{ $section->name }}</h1>
    <a href="{{ route('admin.cms.faq.sections.index') }}" class="btn btn-outline-secondary">رجوع</a>
</div>

<form action="{{ route('admin.cms.faq.store', $section) }}" method="POST" class="mb-4">
    @csrf
    <div class="row">
        <div class="col-md-5">
            <input type="text" name="question" class="form-control" placeholder="السؤال" required>
        </div>
        <div class="col-md-5">
            <textarea name="answer" class="form-control" placeholder="الإجابة" required></textarea>
        </div>
        <div class="col-md-2">
            <input type="number" name="position" class="form-control mb-2" placeholder="الترتيب">
            <button class="btn btn-primary w-100">إضافة</button>
        </div>
    </div>
</form>

<div class="accordion" id="faqAccordion">
    @foreach($section->faqs as $faq)
    <div class="accordion-item">
        <h2 class="accordion-header">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $faq->id }}">
                {{ $faq->question }}
            </button>
        </h2>
        <div id="faq{{ $faq->id }}" class="accordion-collapse collapse">
            <div class="accordion-body">
                {{ $faq->answer }}
                <form action="{{ route('admin.cms.faq.destroy', $faq) }}" method="POST" class="mt-2">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">حذف</button>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection