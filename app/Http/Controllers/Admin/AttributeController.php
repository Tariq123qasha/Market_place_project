<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class AttributeController extends Controller
{
       public function index(Request $request)
    {
        $query = Attribute::with('values');

        // 1. تطبيق الفلاتر
        if ($request->filled('search')) {
            $query->where('id', $request->search); // البحث بالـ ID القادم من SmartSelect
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('is_filterable')) {
            $query->where('is_filterable', $request->is_filterable === '1');
        }

        $attributes = (clone $query)->orderBy('position')->paginate(20);

        // جلب القائمة للبحث الذكي
        $searchableAttributes = Attribute::select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn($a) => ['id' => (string) $a->id, 'name' => $a->name])
            ->toArray();

        // 2. الإحصائيات
        $stats = [
            'total'      => (clone $query)->count(),
            'active'     => (clone $query)->where('is_active', true)->count(),
            'filterable' => (clone $query)->where('is_filterable', true)->count(),
            'inactive'   => (clone $query)->where('is_active', false)->count(),
        ];

        // 3. المخططات
        $typeLabels = [
            'text' => 'نص', 'number' => 'رقم', 'boolean' => 'نعم/لا',
            'select' => 'قائمة منسدلة', 'multi_select' => 'متعدد الاختيار',
            'color' => 'لون', 'image' => 'صورة', 'date' => 'تاريخ',
        ];

        $typeChartData = (clone $query)->selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->get()
            ->map(fn($item) => [
                'name' => $typeLabels[$item->type] ?? $item->type,
                'value' => $item->count
            ])->toArray();

        $chartData = ['type' => $typeChartData];

        // 4. استجابة AJAX
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'html'      => view('admin.attributes._table', compact('attributes'))->render(),
                'stats'     => $stats,
                'chartData' => $chartData,
            ]);
        }

        return view('admin.attributes.index', compact('attributes', 'stats', 'chartData', 'searchableAttributes'));
    }

    public function show(Attribute $attribute): View
    {
        $attribute->load(['values', 'categories']);
        return view('admin.attributes.show', compact('attribute'));
    }
    


    public function destroy(Request $request, Attribute $attribute)
    {
        $attribute->delete();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'تم حذف الخاصية بنجاح']);
        }

        return redirect()->route('admin.attributes.index')->with('success', 'تم حذف الخاصية بنجاح');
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

   
}
