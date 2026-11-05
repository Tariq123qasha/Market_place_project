<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\BranchAdPurchase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchBannerController extends Controller
{
    /**
     * عرض جميع بانرات الفرع.
     */
    public function index(): View
    {
        $banners = Banner::where('created_by', auth()->id())
            ->latest()
            ->paginate(15);

        return view('branch.banners.index', compact('banners'));
    }

    /**
     * عرض صفحة إنشاء بانر.
     */
public function create(?int $purchaseId = null): View|RedirectResponse
{
    $purchase = $this->getActiveBannerPurchase($purchaseId);

    if (!$purchase) {
        return redirect()->route('branch.advertising.my-ads')
            ->with('error', 'لا توجد باقة بانر نشطة. اشترِ باقة أولاً.');
    }

    $features = $purchase->package->features ?? [];
    $allowedPlacements = $features['placements'] ?? ['home_hero', 'sidebar', 'footer'];
    $allowedSizes = $features['sizes'] ?? ['full_width', 'half_width', 'square', 'vertical', 'horizontal'];
    $maxBanners = $purchase->max_banners;

    $createdBanners = Banner::where('branch_ad_purchase_id', $purchase->id)->count();

    if ($maxBanners !== null && $createdBanners >= $maxBanners) {
        return redirect()->route('branch.banners.index')
            ->with('error', 'لقد استنفدت الحد الأقصى للبانرات.');
    }

    // ✅ منتجات الفرع النشطة
    $branchProducts = \App\Models\Product::where('branch_id', auth()->user()->branch->id)
        ->where('status', 'active')
        ->get(['id', 'name', 'slug']);

    // ✅ التصنيفات النشطة (كل التصنيفات أو تصنيفات المنصة)
    $categories = \App\Models\Category::where('is_active', true)->get(['id', 'name', 'slug']);

    return view('branch.banners.create', compact(
        'purchase',
        'allowedPlacements',
        'allowedSizes',
        'maxBanners',
        'createdBanners',
        'branchProducts',
        'categories'
    ));
}

    /**
     * حفظ البانر بعد التحقق من الميزات.
     */
    public function store(Request $request): RedirectResponse
    {
        $purchaseId = $request->input('purchase_id');
        $purchase = $this->getActiveBannerPurchase($purchaseId);

        if (!$purchase) {
            return back()->with('error', 'لا توجد باقة بانر نشطة.');
        }

        $features = $purchase->package->features ?? [];
        $allowedPlacements = $features['placements'] ?? ['home_hero', 'sidebar', 'footer'];
        $allowedSizes = $features['sizes'] ?? ['full_width', 'half_width', 'square', 'vertical', 'horizontal'];
        $maxBanners = $purchase->max_banners;

        // ✅ التحقق من الحد الأقصى
        $createdBanners = Banner::where('branch_ad_purchase_id', $purchase->id)->count();
        if ($maxBanners !== null && $createdBanners >= $maxBanners) {
            return back()->with('error', 'لقد استنفدت الحد الأقصى للبانرات.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:300',
            'description' => 'nullable|string',
            'image_desktop' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image_mobile' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'link_url' => 'nullable|string|max:500',
            'link_type' => 'required|in:internal,external,product,category,promotion',
            'link_target' => 'required|in:_self,_blank',
            'button_text' => 'nullable|string|max:50',
            'placement' => ['required', 'in:' . implode(',', $allowedPlacements)],
            'size' => ['required', 'in:' . implode(',', $allowedSizes)],
            'position' => 'nullable|integer|min:0',
        ]);

        $validated['image_url_desktop'] = null;
        $validated['image_url_mobile'] = null;

        if ($request->hasFile('image_desktop')) {
            $validated['image_url_desktop'] = $this->uploadImage($request->file('image_desktop'), 'banners');
        }
        if ($request->hasFile('image_mobile')) {
            $validated['image_url_mobile'] = $this->uploadImage($request->file('image_mobile'), 'banners');
        }

        Banner::create([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'description' => $validated['description'] ?? null,
            'image_url_desktop' => $validated['image_url_desktop'],
            'image_url_mobile' => $validated['image_url_mobile'],
            'link_url' => $validated['link_url'] ?? null,
            'link_type' => $validated['link_type'],
            'link_target' => $validated['link_target'],
            'button_text' => $validated['button_text'] ?? null,
            'placement' => $validated['placement'],
            'size' => $validated['size'],
            'position' => $validated['position'] ?? 0,
            'starts_at' => now(),
            'expires_at' => $purchase->expires_at,
            'is_active' => true,
            'created_by' => auth()->id(),
            'branch_ad_purchase_id' => $purchase->id,
        ]);

        return redirect()->route('branch.banners.index')
            ->with('success', 'تم إنشاء البانر بنجاح.');
    }

    /**
     * عرض صفحة تعديل بانر.
     */
  public function edit(Banner $banner): View
{
    $this->authorizeBranchBanner($banner);

    $purchase = $banner->branchAdPurchase;
    $features = $purchase?->package?->features ?? [];
    $allowedPlacements = $features['placements'] ?? ['home_hero', 'sidebar', 'footer'];
    $allowedSizes = $features['sizes'] ?? ['full_width', 'half_width', 'square', 'vertical', 'horizontal'];

    $branchProducts = \App\Models\Product::where('branch_id', auth()->user()->branch->id)
        ->where('status', 'active')
        ->get(['id', 'name', 'slug']);

    $categories = \App\Models\Category::where('is_active', true)->get(['id', 'name', 'slug']);

    return view('branch.banners.edit', compact(
        'banner',
        'allowedPlacements',
        'allowedSizes',
        'branchProducts',
        'categories'
    ));
}

    /**
     * تحديث بيانات البانر.
     */
    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $this->authorizeBranchBanner($banner);

        $purchase = $banner->branchAdPurchase;
        if (!$purchase) {
            return back()->with('error', 'البانر غير مرتبط بباقة.');
        }

        $features = $purchase->package->features ?? [];
        $allowedPlacements = $features['placements'] ?? ['home_hero', 'sidebar', 'footer'];
        $allowedSizes = $features['sizes'] ?? ['full_width', 'half_width', 'square', 'vertical', 'horizontal'];

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:300',
            'description' => 'nullable|string',
            'image_desktop' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image_mobile' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'link_url' => 'nullable|string|max:500',
            'link_type' => 'required|in:internal,external,product,category,promotion',
            'link_target' => 'required|in:_self,_blank',
            'button_text' => 'nullable|string|max:50',
            'placement' => ['required', 'in:' . implode(',', $allowedPlacements)],
            'size' => ['required', 'in:' . implode(',', $allowedSizes)],
            'position' => 'nullable|integer|min:0',
        ]);

        if ($request->hasFile('image_desktop')) {
            $this->deleteImage($banner->image_url_desktop);
            $validated['image_url_desktop'] = $this->uploadImage($request->file('image_desktop'), 'banners');
        }
        if ($request->hasFile('image_mobile')) {
            $this->deleteImage($banner->image_url_mobile);
            $validated['image_url_mobile'] = $this->uploadImage($request->file('image_mobile'), 'banners');
        }

        $banner->update($validated);

        return redirect()->route('branch.banners.index')->with('success', 'تم تحديث البانر.');
    }

    /**
     * حذف بانر.
     */
    public function destroy(Banner $banner): RedirectResponse
    {
        $this->authorizeBranchBanner($banner);
        $this->deleteImage($banner->image_url_desktop);
        $this->deleteImage($banner->image_url_mobile);
        $banner->delete();

        return redirect()->route('branch.banners.index')->with('success', 'تم حذف البانر.');
    }

    /**
     * التحقق من أن البانر يخص الفرع الحالي.
     */
    private function authorizeBranchBanner(Banner $banner): void
    {
        abort_if($banner->created_by !== auth()->id(), 403);
    }

    /**
     * جلب باقة بانر نشطة (حسب معرف الشراء إن وجد، وإلا أحدث واحدة).
     */
    private function getActiveBannerPurchase(?int $purchaseId = null): ?BranchAdPurchase
    {
        $query = BranchAdPurchase::with('package')
            ->where('branch_id', auth()->user()->branch->id)
            ->where('status', 'active')
            ->whereHas('package', fn($q) => $q->where('type', 'banner'));

        if ($purchaseId) {
            $query->where('id', $purchaseId);
        } else {
            $query->latest();
        }

        return $query->first();
    }

    /**
     * رفع صورة إلى public/uploads/banners.
     */
    private function uploadImage($file, string $folder): string
    {
        $destinationPath = public_path('uploads/' . $folder);
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move($destinationPath, $filename);

        return $folder . '/' . $filename;
    }

    /**
     * حذف صورة من الخادم.
     */
    private function deleteImage(?string $path): void
    {
        if ($path) {
            $fullPath = public_path('uploads/' . $path);
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }
    }
}