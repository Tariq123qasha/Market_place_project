@extends('layouts.frontend')

@section('title', $page->title)
@section('meta_description', $page->meta_description)

@section('content')
<div class="container py-5">
    <div class="max-w-3xl mx-auto">
        <h1 class="text-3xl font-bold mb-4">{{ $page->title }}</h1>
        @if($page->featured_image)
            <img src="{{ $page->featured_image }}" alt="{{ $page->title }}" class="rounded-xl mb-4">
        @endif
        <div class="prose max-w-none">
            {!! $page->content !!}
        </div>
    </div>
</div>
@endsection