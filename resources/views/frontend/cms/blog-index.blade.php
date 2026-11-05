@extends('layouts.frontend')

@section('title', 'المدونة')

@section('content')
<div class="container py-5">
    <h1 class="text-3xl font-bold mb-4">المدونة</h1>
    <div class="row">
        @forelse($posts as $post)
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                @if($post->featured_image)
                <img src="{{ $post->featured_image }}" class="card-img-top" style="height:180px;object-fit:cover;">
                @endif
                <div class="card-body">
                    <h5 class="card-title">{{ $post->title }}</h5>
                    <p class="text-muted small">{{ $post->published_at?->format('d F Y') }}</p>
                    <p>{{ Str::limit($post->excerpt, 100) }}</p>
                    <a href="{{ route('blog.show', $post->slug) }}" class="btn btn-primary btn-sm">اقرأ المزيد</a>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12"><div class="alert alert-info">لا توجد مقالات</div></div>
        @endforelse
    </div>
    {{ $posts->links() }}
</div>
@endsection