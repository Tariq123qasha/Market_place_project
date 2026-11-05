<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    /**
     * عرض جميع القوائم.
     */
    public function index(): View
    {
        $menus = Menu::with('items.children')->get();
        return view('admin.cms.menus.index', compact('menus'));
    }

    /**
     * عرض صفحة إنشاء قائمة.
     */
    public function create(): View
    {
        return view('admin.cms.menus.create');
    }

    /**
     * حفظ قائمة جديدة.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'code'        => 'required|string|max:50|unique:menus,code',
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ]);

        Menu::create($validated);

        return redirect()->route('admin.cms.menus.index')
            ->with('success', 'تم إنشاء القائمة');
    }

    /**
     * عرض صفحة تعديل قائمة مع عناصرها.
     */
    public function edit(Menu $menu): View
    {
        $menu->load('items.children');
        return view('admin.cms.menus.edit', compact('menu'));
    }

    /**
     * تحديث القائمة.
     */
    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'code'        => 'required|string|max:50|unique:menus,code,' . $menu->id,
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ]);

        $menu->update($validated);

        return back()->with('success', 'تم تحديث القائمة');
    }

    /**
     * حذف قائمة (مع منع حذف القائمة الرئيسية).
     */
    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->code === 'header' || $menu->code === 'footer') {
            return back()->with('error', 'لا يمكن حذف هذه القائمة الأساسية');
        }

        $menu->delete();
        return redirect()->route('admin.cms.menus.index')->with('success', 'تم حذف القائمة');
    }

    /**
     * إضافة عنصر جديد لقائمة.
     */
    public function addItem(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id'       => 'nullable|exists:menu_items,id',
            'type'            => 'required|in:page,link,category,brand,custom',
            'title'           => 'required|string|max:150',
            'url'             => 'nullable|string|max:500',
            'target'          => 'required|in:_self,_blank',
            'icon_class'      => 'nullable|string|max:50',
            'reference_type'  => 'nullable|string|max:50',
            'reference_id'    => 'nullable|integer',
            'position'        => 'nullable|integer|min:0',
            'is_active'       => 'boolean',
            'show_for_guests_only'    => 'boolean',
            'show_for_logged_in_only' => 'boolean',
        ]);

        $validated['menu_id'] = $menu->id;

        MenuItem::create($validated);

        return back()->with('success', 'تمت إضافة العنصر');
    }

    /**
     * تحديث عنصر قائمة.
     */
    public function updateItem(Request $request, MenuItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id'       => 'nullable|exists:menu_items,id',
            'type'            => 'required|in:page,link,category,brand,custom',
            'title'           => 'required|string|max:150',
            'url'             => 'nullable|string|max:500',
            'target'          => 'required|in:_self,_blank',
            'icon_class'      => 'nullable|string|max:50',
            'reference_type'  => 'nullable|string|max:50',
            'reference_id'    => 'nullable|integer',
            'position'        => 'nullable|integer|min:0',
            'is_active'       => 'boolean',
        ]);

        $item->update($validated);

        return back()->with('success', 'تم تحديث العنصر');
    }

    /**
     * حذف عنصر قائمة.
     */
    public function destroyItem(MenuItem $item): RedirectResponse
    {
        $item->delete();
        return back()->with('success', 'تم حذف العنصر');
    }
}