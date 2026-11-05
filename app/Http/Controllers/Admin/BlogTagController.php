<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

class BlogTagController extends Controller
{
    public function index(): View
    {
        $tags = BlogTag::latest()->paginate(20);
        return view('admin.cms.blog.tags.index', compact('tags'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:blog_tags,name']);
        BlogTag::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
        ]);
        return back()->with('success', 'تم إنشاء الوسم');
    }

    public function update(Request $request, BlogTag $tag): RedirectResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:blog_tags,name,' . $tag->id]);
        $tag->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
        ]);
        return back()->with('success', 'تم تحديث الوسم');
    }

    public function destroy(BlogTag $tag): RedirectResponse
    {
        $tag->delete();
        return back()->with('success', 'تم حذف الوسم');
    }
}