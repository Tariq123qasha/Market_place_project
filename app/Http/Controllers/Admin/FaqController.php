<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(FaqSection $section): View
    {
        $section->load('faqs');
        return view('admin.cms.faq.index', compact('section'));
    }

    public function store(Request $request, FaqSection $section): RedirectResponse
    {
        $request->validate([
            'question' => 'required|string',
            'answer'   => 'required|string',
            'position' => 'nullable|integer|min:0',
        ]);

        $section->faqs()->create([
            'question' => $request->question,
            'answer'   => $request->answer,
            'position' => $request->position ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'تمت إضافة السؤال');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($request->only(['question', 'answer', 'position', 'is_active']));
        return back()->with('success', 'تم تحديث السؤال');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();
        return back()->with('success', 'تم حذف السؤال');
    }
}