<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\AdvertisingPackage;
use App\Models\BranchAdPurchase;
use App\Services\AdvertisingPackageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdvertisingController extends Controller
{
    public function __construct(protected AdvertisingPackageService $packageService) {}

    public function packages(): View
    {
        $packages = AdvertisingPackage::active()->get();
        return view('branch.advertising.packages', compact('packages'));
    }

    public function purchaseForm(AdvertisingPackage $package): View
    {
        // إذا كانت الباقة غير نشطة، توجيه مع رسالة
        if (!$package->is_active) {
            return redirect()->route('branch.advertising.packages')
                ->with('error', 'هذه الباقة غير نشطة');
        }

        $branch = auth()->user()->branch;
        $products = \App\Models\Product::where('branch_id', $branch->id)
            ->where('status', 'active')
            ->get();

        return view('branch.advertising.purchase', compact('package', 'products'));
    }

    public function purchase(Request $request, AdvertisingPackage $package): RedirectResponse
    {
        $branch = auth()->user()->branch;

        $request->validate([
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:products,id',
        ]);

        try {
            $this->packageService->purchase($branch, $package, $request->product_ids ?? []);
            return redirect()->route('branch.advertising.my-ads')
                ->with('success', 'تم شراء الباقة وتفعيلها بنجاح');
        } catch (\App\Exceptions\InsufficientBalanceException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\App\Exceptions\PackageNotActiveException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
public function renew(BranchAdPurchase $purchase): RedirectResponse
{
    if ($purchase->branch_id !== auth()->user()->branch->id) {
        abort(403);
    }

    try {
        $newPurchase = $this->packageService->renew($purchase);
        return back()->with('success', 'تم تجديد الباقة بنجاح');
    } catch (\App\Exceptions\InsufficientBalanceException $e) {
        return back()->with('error', $e->getMessage());
    } catch (\Exception $e) {
        return back()->with('error', $e->getMessage());
    }
}
public function addProductsForm(BranchAdPurchase $purchase): View
{
    $this->authorizePurchase($purchase);

    if (!in_array($purchase->package->type, ['featured_products', 'search_priority'])) {
        abort(403, 'هذه الباقة لا تدعم إضافة منتجات');
    }

    $products = \App\Models\Product::where('branch_id', auth()->user()->branch->id)
        ->where('status', 'active')
        ->get();

    return view('branch.advertising.add-products', compact('purchase', 'products'));
}

public function addProducts(Request $request, BranchAdPurchase $purchase): RedirectResponse
{
    $this->authorizePurchase($purchase);

    $validated = $request->validate([
        'product_ids' => 'required|array',
        'product_ids.*' => 'exists:products,id',
    ]);

    try {
        $this->packageService->addProductsToPurchase($purchase, $validated['product_ids']);
        return redirect()->route('branch.advertising.my-ads')
            ->with('success', 'تمت إضافة المنتجات بنجاح');
    } catch (\Exception $e) {
        return back()->with('error', $e->getMessage());
    }
}

protected function authorizePurchase(BranchAdPurchase $purchase): void
{
    abort_if($purchase->branch_id !== auth()->user()->branch->id, 403);
}
    public function myAds(): View
    {
        $purchases = BranchAdPurchase::where('branch_id', auth()->user()->branch->id)
            ->with('package')
            ->latest()
            ->paginate(15);

        return view('branch.advertising.my-ads', compact('purchases'));
    }
}