<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FaqSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

class FaqSectionController extends Controller
{
    public function index(): View
    {
        $sections = FaqSection::withCount('faqs')->orderBy('position')->get();
        return view('admin.cms.faq.sections.index', compact('sections'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['name' => 'required|string|max:150']);
        FaqSection::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'icon_class' => $request->icon_class,
            'position' => $request->position ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);
        return back()->with('success', 'تم إنشاء القسم');
    }

    public function update(Request $request, FaqSection $section): RedirectResponse
    {
        $request->validate(['name' => 'required|string|max:150']);
        $section->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'icon_class' => $request->icon_class,
            'position' => $request->position ?? $section->position,
            'is_active' => $request->boolean('is_active', true),
        ]);
        return back()->with('success', 'تم تحديث القسم');
    }

    public function destroy(FaqSection $section): RedirectResponse
    {
        $section->delete();
        return back()->with('success', 'تم حذف القسم');
    }
}