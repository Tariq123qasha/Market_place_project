<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Services\BlogService;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        $posts = app(BlogService::class)->getPublishedPaginated(9);
        return view('frontend.blog.index', compact('posts'));
    }

    public function show(string $slug): View
    {
        $post = app(BlogService::class)->getBySlug($slug);
        abort_if(!$post, 404);
        app(BlogService::class)->incrementViews($post);

        return view('frontend.blog.show', compact('post'));
    }
}