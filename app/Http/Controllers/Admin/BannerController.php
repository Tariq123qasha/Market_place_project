<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\BannerService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class BannerController extends Controller
{
    /**
     * الحد الأقصى للبنرات النشطة.
     */
    private const MAX_ACTIVE = 20;


    /**
     * عرض البنرات والإحصائيات والمخططات.
     */
   public function index(Request $request): View|JsonResponse
{
    // الاستعلام الأساسي مع الفلاتر
    $query = Banner::query()
        ->with('createdBy')
        ->when($request->filled('placement'), function ($q) use ($request) {
            $q->where('placement', $request->input('placement'));
        })
        ->when(
            in_array((string) $request->input('is_active'), ['0', '1'], true),
            function ($q) use ($request) {
                $q->where('is_active', (int) $request->input('is_active'));
            }
        )
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = trim($request->input('search'));

            $q->where(function ($subQuery) use ($search) {
                $subQuery
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%");
            });
        });

    /*
    |--------------------------------------------------------------------------
    | الإحصائيات حسب الفلاتر
    |--------------------------------------------------------------------------
    */

    $statsRow = (clone $query)
        ->reorder()
        ->selectRaw('
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active,
            COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) as inactive,
            COALESCE(SUM(impressions_count), 0) as impressions,
            COALESCE(SUM(clicks_count), 0) as clicks
        ')
        ->first();

    $stats = [
        'total'       => (int) $statsRow->total,
        'active'      => (int) $statsRow->active,
        'inactive'    => (int) $statsRow->inactive,
        'impressions' => (int) $statsRow->impressions,
        'clicks'      => (int) $statsRow->clicks,
    ];

    /*
    |--------------------------------------------------------------------------
    | توزيع البنرات حسب الموضع
    |--------------------------------------------------------------------------
    */

    $placementLabels = [
        'home_hero'      => 'البنر الرئيسي',
        'home_secondary' => 'بنر ثانوي',
        'sidebar'        => 'الشريط الجانبي',
        'footer'         => 'أسفل الصفحة',
    ];

    $placementStats = (clone $query)
        ->reorder()
        ->selectRaw('placement, COUNT(*) as total')
        ->groupBy('placement')
        ->get()
        ->map(function ($item) use ($placementLabels) {
            return [
                'name' => $placementLabels[$item->placement]
                    ?? $item->placement,
                'value' => (int) $item->total,
            ];
        })
        ->values();

    /*
    |--------------------------------------------------------------------------
    | أداء البنرات خلال آخر 30 يومًا
    |--------------------------------------------------------------------------
    */

    $bannerIds = (clone $query)
        ->reorder()
        ->select('id');

    $startDate = today()->subDays(29)->toDateString();
    $endDate = today()->toDateString();

    $dailyStats = \App\Models\BannerStat::query()
        ->selectRaw('
            DATE(date) as stat_date,
            SUM(impressions) as impressions,
            SUM(clicks) as clicks
        ')
        ->whereIn('banner_id', $bannerIds)
        ->whereDate('date', '>=', $startDate)
        ->whereDate('date', '<=', $endDate)
        ->groupBy('stat_date')
        ->orderBy('stat_date')
        ->get()
        ->keyBy('stat_date');

    $performanceStats = collect(range(0, 29))
        ->map(function ($day) use ($dailyStats) {
            $date = today()
                ->subDays(29 - $day)
                ->toDateString();

            $row = $dailyStats->get($date);

            return [
                'date' => $date,
                'impressions' => (int) ($row->impressions ?? 0),
                'clicks' => (int) ($row->clicks ?? 0),
            ];
        })
        ->values();

    /*
    |--------------------------------------------------------------------------
    | البنرات والصفحات
    |--------------------------------------------------------------------------
    */

    $banners = (clone $query)
        ->latest()
        ->paginate(20)
        ->withQueryString();

    /*
    |--------------------------------------------------------------------------
    | استجابة AJAX
    |--------------------------------------------------------------------------
    */

    if ($request->ajax() || $request->expectsJson()) {

        $html = view(
            'admin.banners.partials._table',
            compact('banners')
        )->render();

        return response()->json([
            'success' => true,
            'html' => $html,
            'stats' => $stats,
            'placementStats' => $placementStats,
            'performanceStats' => $performanceStats,
            'total' => $banners->total(),
        ]);
    }

    return view(
        'admin.banners.index',
        compact(
            'banners',
            'stats',
            'placementStats',
            'performanceStats'
        )
    );
}

    /**
     * صفحة إنشاء بنر.
     *
     * أبقِ منطق الصفحة الأصلي هنا.
     */
    public function create(): View
    {
        return view('admin.banners.create');
    }


    /**
     * حفظ بنر جديد.
     *
     * احتفظ هنا بدالة store الأصلية كاملة،
     * بما فيها قواعد التحقق ورفع الصور.
     */
    public function store(Request $request): RedirectResponse
    {
        abort(
            501,
            'يجب دمج دالة store الأصلية للحفاظ على قواعد التحقق ورفع الصور.'
        );
    }


    /**
     * عرض إحصائيات بنر.
     */
    public function stats(Banner $banner): View
    {
        $banner->load('stats');

        $stats = $banner->stats()
            ->latest('date')
            ->paginate(30);

        $totals = $banner->stats()
            ->selectRaw('
                COALESCE(SUM(impressions), 0) as impressions,
                COALESCE(SUM(clicks), 0) as clicks,
                COALESCE(SUM(orders_generated), 0) as orders,
                COALESCE(SUM(revenue_generated), 0) as revenue
            ')
            ->first();

        $todayStat = $banner->stats()
            ->whereDate('date', today())
            ->first();

        $chartStats = $banner->stats()
            ->whereDate('date', '>=', now()->subDays(89)->toDateString())
            ->orderBy('date')
            ->get();

        $chartImpressions = $chartStats
            ->pluck('impressions')
            ->map(fn ($value) => (int) $value)
            ->values();

        $chartClicks = $chartStats
            ->pluck('clicks')
            ->map(fn ($value) => (int) $value)
            ->values();

        return view(
            'admin.banners.stats',
            compact(
                'banner',
                'stats',
                'totals',
                'todayStat',
                'chartImpressions',
                'chartClicks'
            )
        );
    }


    /**
     * صفحة تعديل بنر.
     */
    public function edit(Banner $banner): View
    {
        return view(
            'admin.banners.edit',
            compact('banner')
        );
    }


    /**
     * تحديث بنر.
     *
     * احتفظ هنا بدالة update الأصلية كاملة،
     * بما فيها قواعد التحقق وإدارة الصور.
     */
    public function update(
        Request $request,
        Banner $banner
    ): RedirectResponse {

        abort(
            501,
            'يجب دمج دالة update الأصلية للحفاظ على قواعد التحقق وإدارة الصور.'
        );
    }


    /**
     * تفعيل أو تعطيل بنر.
     *
     * منطق التفعيل والتحقق من الحد الأقصى موجود في BannerService.
     */
public function toggle(
    Request $request,
    Banner $banner,
    BannerService $bannerService
): JsonResponse|RedirectResponse {

    try {
        $result = $bannerService->toggle($banner);

        if (!$result['success']) {

            if ($request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'is_active' => $result['is_active'],
                ], 422);
            }

            return back()->with('error', $result['message']);
        }

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'is_active' => $result['is_active'],
            ]);
        }

        return back()->with('success', $result['message']);

    } catch (\Throwable $e) {

        Log::error('Banner toggle failed', [
            'banner_id' => $banner->id,
            'error' => $e->getMessage(),
        ]);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'تعذر تغيير حالة البنر.',
            ], 500);
        }

        return back()->with('error', 'تعذر تغيير حالة البنر.');
    }
}


    /**
     * حذف بنر وصوره.
     */
public function destroy(
    Request $request,
    Banner $banner,
    BannerService $bannerService
): JsonResponse|RedirectResponse {

    $images = [
        $banner->image_url_desktop,
        $banner->image_url_tablet,
        $banner->image_url_mobile,
    ];

    try {

        DB::transaction(function () use ($banner) {
            $banner->delete();
        });

        foreach ($images as $image) {
            if ($image) {
                $this->deleteImage($image);
            }
        }

        $message = 'تم حذف البنر بنجاح.';

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);

    } catch (\Throwable $e) {

        Log::error('Banner deletion failed', [
            'banner_id' => $banner->id,
            'error' => $e->getMessage(),
        ]);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'تعذر حذف البنر. يرجى المحاولة مرة أخرى.',
            ], 500);
        }

        return back()->with(
            'error',
            'تعذر حذف البنر. يرجى المحاولة مرة أخرى.'
        );
    }
}


    /**
     * رفع صورة البنر.
     *
     * أبقِ هذه الدالة مطابقة لآلية الرفع الأصلية
     * إذا كانت لديك قيود أو معالجة إضافية.
     */
    private function uploadImage($file): string
    {
        $directory = public_path('uploads/banners');

        if (!File::exists($directory)) {
            File::makeDirectory(
                $directory,
                0755,
                true
            );
        }

        $filename = now()->format('YmdHis')
            . '_'
            . uniqid()
            . '.'
            . $file->getClientOriginalExtension();

        $file->move($directory, $filename);

        return 'banners/' . $filename;
    }


    /**
     * حذف صورة من مجلد البنرات.
     */
    private function deleteImage(?string $image): void
    {
        if (!$image) {
            return;
        }

        $path = public_path('uploads/' . ltrim($image, '/'));

        if (File::exists($path) && File::isFile($path)) {
            File::delete($path);
        }
    }
}