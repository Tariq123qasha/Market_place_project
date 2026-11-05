<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttributeController extends Controller
{
    /**
     * عرض جميع الخصائص
     */
    public function index(): View
    {
        $attributes = Attribute::with('values')->orderBy('position')->paginate(20);
        return view('admin.attributes.index', compact('attributes'));
    }

    /**
     * عرض صفحة إنشاء خاصية
     */
    public function create(): View
    {
        return view('admin.attributes.create');
    }

    /**
     * حفظ خاصية جديدة
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:attributes,name'],
            'type' => ['required', 'in:text,number,boolean,select,multi_select,color,image,date'],
            'is_filterable' => ['boolean'],
            'is_required' => ['boolean'],
        ]);

        $attribute = Attribute::create($request->all());

        return redirect()->route('admin.attributes.index')
            ->with('success', 'تم إنشاء الخاصية بنجاح');
    }

    /**
     * عرض صفحة تعديل خاصية
     */
    public function edit(Attribute $attribute): View
    {
        $attribute->load('values');
        return view('admin.attributes.edit', compact('attribute'));
    }

    /**
     * تحديث خاصية
     */
    public function update(Request $request, Attribute $attribute): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:attributes,name,' . $attribute->id],
            'type' => ['required', 'in:text,number,boolean,select,multi_select,color,image,date'],
            'is_filterable' => ['boolean'],
            'is_required' => ['boolean'],
        ]);

        $attribute->update($request->all());

        return redirect()->route('admin.attributes.index')
            ->with('success', 'تم تحديث الخاصية بنجاح');
    }

    /**
     * حذف خاصية
     */
    public function destroy(Attribute $attribute): RedirectResponse
    {
        $attribute->delete();

        return redirect()->route('admin.attributes.index')
            ->with('success', 'تم حذف الخاصية بنجاح');
    }
}