<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;

class VariantController extends Controller
{
    /**
     * حذف متغير من صفحة التعديل
     */
    public function destroy(ProductVariant $variant): RedirectResponse
    {
        // التحقق من أن المتغير يخص فرعًا حاليًا
        if ($variant->product->branch_id !== auth()->user()->branch->id) {
            abort(403, 'غير مصرح لك بحذف هذا المتغير');
        }

        // منع حذف متغير له حركات مخزنية
        if ($variant->hasInventoryMovements()) {
            return back()->with('error', 'لا يمكن حذف هذا المتغير لوجود حركات مخزنية عليه.');
        }

        // منع حذف آخر متغير متبقٍ
        $product = $variant->product;
        if ($product->variants()->count() <= 1) {
            return back()->with('error', 'لا يمكن حذف المتغير الوحيد للمنتج.');
        }

        $variant->delete();

        return back()->with('success', 'تم حذف المتغير بنجاح.');
    }
}