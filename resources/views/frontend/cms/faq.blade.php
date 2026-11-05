@extends('layouts.frontend')

@section('title', 'الأسئلة الشائعة')

@section('content')
<div class="container py-5">
    <h1 class="text-3xl font-bold mb-4">الأسئلة الشائعة</h1>
    @foreach($sections as $section)
    <div class="mb-4">
        <h3 class="h4 mb-3">{{ $section->name }}</h3>
        <div class="accordion" id="faqSection{{ $section->id }}">
            @foreach($section->faqs as $faq)
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading{{ $faq->id }}">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $faq->id }}">
                        {{ $faq->question }}
                    </button>
                </h2>
                <div id="collapse{{ $faq->id }}" class="accordion-collapse collapse" data-bs-parent="#faqSection{{ $section->id }}">
                    <div class="accordion-body">{{ $faq->answer }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endforeach
</div>
@endsection