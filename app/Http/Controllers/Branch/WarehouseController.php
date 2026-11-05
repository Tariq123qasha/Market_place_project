<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    /**
     * عرض جميع المستودعات
     */
    public function index(): View
    {
        $branch = auth()->user()->branch;
        $warehouses = $branch->warehouses()->latest()->paginate(10);

        return view('branch.warehouses.index', compact('warehouses'));
    }

    /**
     * عرض صفحة إنشاء مستودع
     */
    public function create(): View
    {
        return view('branch.warehouses.create');
    }

    /**
     * حفظ مستودع جديد
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
        ]);

        $branch = auth()->user()->branch;

        Warehouse::create([
            'branch_id' => $branch->id,
            'name' => $request->name,
            'city' => $request->city,
            'address' => $request->address,
            'country' => $request->country ?? 'السعودية',
            'is_default' => $branch->warehouses()->count() === 0,
        ]);

        return redirect()->route('branch.warehouses.index')
            ->with('success', 'تم إنشاء المستودع بنجاح');
    }

    /**
     * عرض صفحة تعديل مستودع
     */
    public function edit(Warehouse $warehouse): View
    {
        if ($warehouse->branch_id !== auth()->user()->branch->id) {
            abort(403);
        }

        return view('branch.warehouses.edit', compact('warehouse'));
    }

    /**
     * تحديث مستودع
     */
    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->branch_id !== auth()->user()->branch->id) {
            abort(403);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
        ]);

        $warehouse->update($request->all());

        return redirect()->route('branch.warehouses.index')
            ->with('success', 'تم تحديث المستودع بنجاح');
    }

    /**
     * حذف مستودع
     */
    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->branch_id !== auth()->user()->branch->id) {
            abort(403);
        }

        $warehouse->delete();

        return redirect()->route('branch.warehouses.index')
            ->with('success', 'تم حذف المستودع بنجاح');
    }
}