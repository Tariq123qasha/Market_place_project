<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

class BlogCategoryController extends Controller
{
    public function index(): View
    {
        $categories = BlogCategory::orderBy('position')->paginate(20);
        return view('admin.cms.blog.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.cms.blog.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:blog_categories,name',
        ]);

        BlogCategory::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
            'position' => $request->position ?? 0,
        ]);

        return redirect()->route('admin.cms.blog.categories.index')->with('success', 'تم إنشاء التصنيف');
    }

    public function edit(BlogCategory $category): View
    {
        return view('admin.cms.blog.categories.edit', compact('category'));
    }

    public function update(Request $request, BlogCategory $category): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:blog_categories,name,' . $category->id,
        ]);

        $category->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
            'position' => $request->position ?? $category->position,
        ]);

        return back()->with('success', 'تم تحديث التصنيف');
    }

    public function destroy(BlogCategory $category): RedirectResponse
    {
        if ($category->posts()->exists()) {
            return back()->with('error', 'لا يمكن حذف تصنيف يحتوي على مقالات');
        }
        $category->delete();
        return redirect()->route('admin.cms.blog.categories.index')->with('success', 'تم حذف التصنيف');
    }
}l