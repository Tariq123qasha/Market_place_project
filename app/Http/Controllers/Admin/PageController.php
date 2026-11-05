<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\PageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(protected PageService $pageService) {}

    /**
     * عرض جميع الصفحات.
     */
    public function index(): View
    {
        $pages = Page::with('creator')->latest()->paginate(20);
        return view('admin.cms.pages.index', compact('pages'));
    }

    /**
     * عرض صفحة إنشاء صفحة جديدة.
     */
    public function create(): View
    {
        return view('admin.cms.pages.create');
    }

    /**
     * حفظ صفحة جديدة.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255|unique:pages,slug',
            'content'          => 'nullable|string',
            'excerpt'          => 'nullable|string|max:500',
            'featured_image'   => 'nullable|string|max:500',
            'status'           => 'required|in:draft,published,archived',
            'is_system_page'   => 'boolean',
            'meta_title'       => 'nullable|string|max:100',
            'meta_description' => 'nullable|string|max:200',
            'meta_keywords'    => 'nullable|string|max:255',
            'template'         => 'nullable|string|max:50',
            'position'         => 'nullable|integer|min:0',
        ]);

        $validated['created_by'] = auth()->id();
        if ($request->status === 'published') {
            $validated['published_at'] = now();
        }

        $this->pageService->save($validated);

        return redirect()->route('admin.cms.pages.index')
            ->with('success', 'تم إنشاء الصفحة بنجاح');
    }

    /**
     * عرض صفحة تعديل صفحة.
     */
    public function edit(Page $page): View
    {
        return view('admin.cms.pages.edit', compact('page'));
    }

    /**
     * تحديث صفحة.
     */
    public function update(Request $request, Page $page): RedirectResponse
    {
        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255|unique:pages,slug,' . $page->id,
            'content'          => 'nullable|string',
            'excerpt'          => 'nullable|string|max:500',
            'featured_image'   => 'nullable|string|max:500',
            'status'           => 'required|in:draft,published,archived',
            'is_system_page'   => 'boolean',
            'meta_title'       => 'nullable|string|max:100',
            'meta_description' => 'nullable|string|max:200',
            'meta_keywords'    => 'nullable|string|max:255',
            'template'         => 'nullable|string|max:50',
            'position'         => 'nullable|integer|min:0',
        ]);

        $validated['updated_by'] = auth()->id();
        if ($request->status === 'published' && !$page->published_at) {
            $validated['published_at'] = now();
        }

        $this->pageService->save($validated, $page);

        return back()->with('success', 'تم تحديث الصفحة بنجاح');
    }

    /**
     * حذف صفحة.
     */
    public function destroy(Page $page): RedirectResponse
    {
        try {
            $this->pageService->delete($page);
            return redirect()->route('admin.cms.pages.index')->with('success', 'تم حذف الصفحة');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}