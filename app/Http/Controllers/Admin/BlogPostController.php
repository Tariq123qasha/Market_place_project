<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Services\BlogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    public function __construct(protected BlogService $blogService) {}

    public function index(Request $request): View
    {
        $posts = BlogPost::with('category')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->where('title', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(15);

        return view('admin.cms.blog.posts.index', compact('posts'));
    }

    public function create(): View
    {
        $categories = BlogCategory::where('is_active', true)->get();
        $tags = BlogTag::all();
        return view('admin.cms.blog.posts.create', compact('categories', 'tags'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255|unique:blog_posts,slug',
            'content'          => 'required|string',
            'excerpt'          => 'nullable|string|max:500',
            'featured_image'   => 'nullable|string|max:500',
            'status'           => 'required|in:draft,published,archived',
            'category_id'      => 'nullable|exists:blog_categories,id',
            'meta_title'       => 'nullable|string|max:100',
            'meta_description' => 'nullable|string|max:200',
            'is_featured'      => 'boolean',
            'tags'             => 'nullable|array',
            'tags.*'           => 'exists:blog_tags,id',
        ]);

        $validated['created_by'] = auth()->id();
        if ($request->status === 'published') {
            $validated['published_at'] = now();
        }

        $post = $this->blogService->create($validated);

        return redirect()->route('admin.cms.blog.posts.index')->with('success', 'تم إنشاء المقال');
    }

    public function edit(BlogPost $post): View
    {
        $categories = BlogCategory::where('is_active', true)->get();
        $tags = BlogTag::all();
        $postTags = $post->tags->pluck('id')->toArray();
        return view('admin.cms.blog.posts.edit', compact('post', 'categories', 'tags', 'postTags'));
    }

    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255|unique:blog_posts,slug,' . $post->id,
            'content'          => 'required|string',
            'excerpt'          => 'nullable|string|max:500',
            'featured_image'   => 'nullable|string|max:500',
            'status'           => 'required|in:draft,published,archived',
            'category_id'      => 'nullable|exists:blog_categories,id',
            'meta_title'       => 'nullable|string|max:100',
            'meta_description' => 'nullable|string|max:200',
            'is_featured'      => 'boolean',
            'tags'             => 'nullable|array',
            'tags.*'           => 'exists:blog_tags,id',
        ]);

        if ($request->status === 'published' && !$post->published_at) {
            $validated['published_at'] = now();
        }

        $this->blogService->update($post, $validated);

        return back()->with('success', 'تم تحديث المقال');
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $post->delete();
        return redirect()->route('admin.cms.blog.posts.index')->with('success', 'تم حذف المقال');
    }
}