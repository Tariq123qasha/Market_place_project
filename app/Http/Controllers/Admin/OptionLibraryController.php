<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductOption;
use Illuminate\Http\Request;

class OptionLibraryController extends Controller
{
    public function index(Request $request)
{
    $query = ProductOption::whereNull('product_id')->with('values')
        ->when($request->filled('search'), fn($q) => $q->where('name', 'like', '%' . $request->search . '%'))
        ->when($request->filled('display_type'), fn($q) => $q->where('display_type', $request->display_type));

    $options = (clone $query)->latest()->paginate(10)->withQueryString();

    // الإحصائيات
    $stats = [
        'total'   => (clone $query)->count(),
        'color'   => (clone $query)->where('display_type', 'color')->count(),
        'dropdown'=> (clone $query)->where('display_type', 'dropdown')->count(),
        'radio'   => (clone $query)->where('display_type', 'radio')->count(),
    ];

    // المخططات
    $typeChartData = (clone $query)->reorder()->selectRaw('display_type, count(*) as count')
        ->groupBy('display_type')->get()
        ->map(fn($item) => ['name' => match($item->display_type) { 'color'=>'ألوان', 'dropdown'=>'قائمة', 'radio'=>'أزرار', 'image'=>'صور', default=>$item->display_type }, 'value' => $item->count])
        ->toArray();

    $chartData = ['types' => $typeChartData];

    if ($request->ajax() || $request->expectsJson()) {
        return response()->json([
            'html'      => view('admin.options._table', compact('options'))->render(),
            'stats'     => $stats,
            'chartData' => $chartData,
        ]);
    }

    return view('admin.options.index', compact('options', 'stats', 'chartData'));
}
public function show(Request $request, ProductOption $option)
{
    // منع عرض الخيارات المرتبطة بمنتج معين
    abort_if($option->product_id !== null, 404);

    // تحميل القيم والتنويعات المرتبطة بها
    $option->load([
        'values.variants',
    ]);

    // إحصائيات الخيار
    $stats = [
        'values_count' => $option->values->count(),

        'colors_count' => $option->values
            ->whereNotNull('color_hex')
            ->count(),

        'images_count' => $option->values
            ->whereNotNull('image_url')
            ->count(),

        'variants_count' => $option->values
            ->sum(fn ($value) => $value->variants->count()),

        'required' => $option->is_required,
    ];

    // طلب AJAX لإرجاع بيانات الخيار
    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'option' => $option,
            'stats' => $stats,
        ]);
    }

    return view('admin.options.show', compact(
        'option',
        'stats'
    ));
}


public function destroy(Request $request, $id)
{
    $option = ProductOption::whereNull('product_id')->findOrFail($id);
    $option->delete();
    if ($request->ajax()) return response()->json(['success' => true, 'message' => 'تم حذف الخيار']);
    return back()->with('success', 'تم حذف الخيار');
}
public function save(Request $request)
{
    $validated = $request->validate([
        'id' => ['nullable', 'integer'],
        'name' => ['required', 'string', 'max:255'],
        'display_type' => ['required', 'in:dropdown,radio,color,image'],
        'values' => ['required', 'array', 'min:1'],
        'values.*.value' => ['required', 'string', 'max:255'],
        'values.*.color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
    ]);

    try {
        $option = \DB::transaction(function () use ($validated) {

            if (!empty($validated['id'])) {

                $option = ProductOption::whereNull('product_id')
                    ->findOrFail($validated['id']);

                $option->update([
                    'name' => $validated['name'],
                    'display_type' => $validated['display_type'],
                ]);

                // حذف القيم القديمة وإضافة القيم الجديدة
                $option->values()->delete();

            } else {

                $option = ProductOption::create([
                    'product_id' => null,
                    'name' => $validated['name'],
                    'display_type' => $validated['display_type'],
                ]);
            }

            foreach ($validated['values'] as $value) {

                $option->values()->create([
                    'value' => $value['value'],
                    'color_hex' => $validated['display_type'] === 'color'
                        ? ($value['color_hex'] ?? null)
                        : null,
                ]);
            }

            return $option;
        });

        $message = !empty($validated['id'])
            ? 'تم تحديث الخيار بنجاح'
            : 'تم إضافة الخيار بنجاح';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'option' => $option->load('values'),
            ]);
        }

        return back()->with('success', $message);

    } catch (\Throwable $e) {

        \Log::error('Option Library Save Error', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'تعذر حفظ الخيار. تحقق من البيانات وحاول مرة أخرى.',
            ], 500);
        }

        return back()->with('error', 'تعذر حفظ الخيار.');
    }
}

}