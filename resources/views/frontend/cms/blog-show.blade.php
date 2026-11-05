@extends('layouts.frontend')

@section('title', $post->title)
@section('meta_description', $post->meta_description)

@section('content')
<div class="container py-5">
    <div class="max-w-3xl mx-auto">
        <h1 class="text-3xl font-bold mb-2">{{ $post->title }}</h1>
        <p class="text-muted">{{ $post->published_at?->format('d F Y') }} | {{ $post->category?->name }}</p>
        @if($post->featured_image)
            <img src="{{ $post->featured_image }}" class="rounded-xl mb-4">
        @endif
        <div class="prose max-w-none">
            {!! $post->content !!}
        </div>
        @if($post->tags->isNotEmpty())
        <div class="mt-4">
            @foreach($post->tags as $tag)
                <span class="badge bg-secondary me-1">#{{ $tag->name }}</span>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection