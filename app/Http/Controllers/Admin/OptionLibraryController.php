<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductOption;
use Illuminate\Http\Request;

class OptionLibraryController extends Controller
{
    public function index(Request $request)
    {
        $query = ProductOption::whereNull('product_id')->with('values');
        
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        
        $options = $query->latest()->paginate(10);
        return view('admin.options.index', compact('options'));
    }

    // دالة موحدة للحفظ (إضافة أو تعديل) عبر POST
    public function save(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'display_type' => 'required|string|in:dropdown,radio,color,image',
            'values' => 'required|array|min:1',
            'values.*.value' => 'required|string|max:255',
            'values.*.color_hex' => 'nullable|string|max:7',
        ]);

        if ($request->filled('id')) {
            // تعديل
            $option = ProductOption::whereNull('product_id')->findOrFail($request->id);
            $option->update([
                'name' => $request->name,
                'display_type' => $request->display_type,
            ]);
            $option->values()->delete();
            $message = 'تم تحديث الخيار بنجاح';
        } else {
            // إضافة
            $option = ProductOption::create([
                'product_id' => null,
                'name' => $request->name,
                'display_type' => $request->display_type,
            ]);
            $message = 'تم إضافة الخيار بنجاح';
        }

        foreach ($request->values as $val) {
            $option->values()->create([
                'value' => $val['value'],
                'color_hex' => $val['color_hex'] ?? null,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy($id)
    {
        $option = ProductOption::whereNull('product_id')->findOrFail($id);
        $option->delete();
        return back()->with('success', 'تم حذف الخيار بنجاح');
    }
}