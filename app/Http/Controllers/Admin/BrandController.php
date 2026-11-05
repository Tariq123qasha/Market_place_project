<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(
        protected BrandService $brandService
    ) {}

    public function index(): View
    {
        $brands = Brand::orderBy('position')->paginate(20);
        return view('admin.brands.index', compact('brands'));
    }

    public function create(): View
    {
        return view('admin.brands.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'         => ['required', 'string', 'max:150', 'unique:brands,name'],
            'description'  => ['nullable', 'string'],
            'logo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'website'      => ['nullable', 'url', 'max:255'],
            'is_active'    => ['boolean'],
            'is_featured'  => ['boolean'],
        ]);

        $this->brandService->create([
            'name'         => $request->name,
            'description'  => $request->description,
            'logo'         => $request->file('logo'),
            'website'      => $request->website,
            'is_active'    => $request->boolean('is_active', true),
            'is_featured'  => $request->boolean('is_featured'),
        ]);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'تم إنشاء العلامة التجارية بنجاح');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $request->validate([
            'name'         => ['required', 'string', 'max:150', 'unique:brands,name,' . $brand->id],
            'description'  => ['nullable', 'string'],
            'logo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'website'      => ['nullable', 'url', 'max:255'],
            'is_active'    => ['boolean'],
            'is_featured'  => ['boolean'],
            'remove_logo'  => ['nullable', 'boolean'],
        ]);

        $this->brandService->update($brand, [
            'name'         => $request->name,
            'description'  => $request->description,
            'logo'         => $request->file('logo'),
            'website'      => $request->website,
            'is_active'    => $request->boolean('is_active'),
            'is_featured'  => $request->boolean('is_featured'),
            'remove_logo'  => $request->boolean('remove_logo'),
        ]);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'تم تحديث العلامة التجارية بنجاح');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->brandService->delete($brand);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'تم حذف العلامة التجارية بنجاح');
    }
}