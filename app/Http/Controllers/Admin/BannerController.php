<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class BannerController extends Controller
{
    /**
     * الحد الأقصى للبنرات النشطة
     */
    private const MAX_ACTIVE = 20;

    /* ═══════════════════════════════════════════════════════════════
     |  INDEX — عرض جميع البنرات مع فلترة
     ═══════════════════════════════════════════════════════════════ */
    public function index(Request $request): View
    {
        $banners = Banner::with('createdBy')
            ->when($request->filled('placement'),
                fn($q) => $q->where('placement', $request->placement))
            ->when(in_array($request->input('is_active'), ['0', '1'], true),
                fn($q) => $q->where('is_active', (bool) $request->input('is_active')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.banners.index', compact('banners'));
    }

    /* ═══════════════════════════════════════════════════════════════
     |  CREATE — صفحة إضافة بنر جديد
     ═══════════════════════════════════════════════════════════════ */
    public function create(): View
    {
        return view('admin.banners.create');
    }

    /* ═══════════════════════════════════════════════════════════════
     |  STORE — حفظ بنر جديد
     ═══════════════════════════════════════════════════════════════ */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'           => 'required|string|max:200',
            'subtitle'        => 'nullable|string|max:300',
            'description'     => 'nullable|string',
            'image_desktop'   => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image_tablet'    => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image_mobile'    => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'link_url'        => 'nullable|string|max:500',
            'link_type'       => 'required|in:internal,external,product,category,promotion',
            'link_target'     => 'required|in:_self,_blank',
            'button_text'     => 'nullable|string|max:50',
            'placement'       => 'required|string|max:50',
            'position'        => 'nullable|integer|min:0',
            'size'            => 'required|in:full_width,half_width,square,vertical,horizontal',
            'starts_at'       => 'nullable|date',
            'expires_at'      => 'nullable|date|after:starts_at',
            'is_active'       => 'nullable|boolean',
            'target_cities'   => 'nullable|array',
            'target_devices'  => 'nullable|array',
            'max_impressions' => 'nullable|integer|min:1',
            'max_clicks'      => 'nullable|integer|min:1',
        ]);

        // فحص الحد الأقصى للبنرات النشطة
        if ($request->boolean('is_active', true)
            && Banner::where('is_active', true)->count() >= self::MAX_ACTIVE) {
            return back()->withInput()->with('error',
                'تم الوصول للحد الأقصى للبنرات النشطة (' . self::MAX_ACTIVE . ' بنر)');
        }

        // رفع صورة الديسكتوب (إلزامية)
        $validated['image_url_desktop'] = $this->uploadImage(
            $request->file('image_desktop'), 'banners'
        );

        // رفع صورة التابلت (اختيارية)
        if ($request->hasFile('image_tablet')) {
            $validated['image_url_tablet'] = $this->uploadImage(
                $request->file('image_tablet'), 'banners'
            );
        }

        // رفع صورة الموبايل (اختيارية)
        if ($request->hasFile('image_mobile')) {
            $validated['image_url_mobile'] = $this->uploadImage(
                $request->file('image_mobile'), 'banners'
            );
        }

        $validated['created_by'] = auth()->id();
        $validated['is_active']  = $request->boolean('is_active', true);

        Banner::create($validated);

        return redirect()->route('admin.banners.index')
            ->with('success', 'تم إنشاء البنر بنجاح');
    }

    /* ═══════════════════════════════════════════════════════════════
     |  EDIT — صفحة تعديل بنر
     ═══════════════════════════════════════════════════════════════ */
    public function edit(Banner $banner): View
    {
        return view('admin.banners.edit', compact('banner'));
    }

    /* ═══════════════════════════════════════════════════════════════
     |  UPDATE — تحديث بيانات البنر
     ═══════════════════════════════════════════════════════════════ */
    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $validated = $request->validate([
            'title'                => 'required|string|max:200',
            'subtitle'             => 'nullable|string|max:300',
            'description'          => 'nullable|string',
            'image_desktop'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image_tablet'         => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image_mobile'         => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'remove_image_desktop' => 'nullable|boolean',
            'remove_image_tablet'  => 'nullable|boolean',
            'remove_image_mobile'  => 'nullable|boolean',
            'link_url'             => 'nullable|string|max:500',
            'link_type'            => 'required|in:internal,external,product,category,promotion',
            'link_target'          => 'required|in:_self,_blank',
            'button_text'          => 'nullable|string|max:50',
            'placement'            => 'required|string|max:50',
            'position'             => 'nullable|integer|min:0',
            'size'                 => 'required|in:full_width,half_width,square,vertical,horizontal',
            'starts_at'            => 'nullable|date',
            'expires_at'           => 'nullable|date|after:starts_at',
            'is_active'            => 'nullable|boolean',
            'target_cities'        => 'nullable|array',
            'target_devices'       => 'nullable|array',
            'max_impressions'      => 'nullable|integer|min:1',
            'max_clicks'           => 'nullable|integer|min:1',
        ]);

        // فحص الحد الأقصى — فقط عند تفعيل بنر كان معطلاً
        $willBeActive = $request->boolean('is_active', false);
        if ($willBeActive && ! $banner->is_active
            && Banner::where('is_active', true)->count() >= self::MAX_ACTIVE) {
            return back()->withInput()->with('error',
                'تم الوصول للحد الأقصى للبنرات النشطة (' . self::MAX_ACTIVE . ' بنر)');
        }

        // إزالة حقول الملفات من validated (ليست أعمدة في الداتابيز)
        unset(
            $validated['image_desktop'],
            $validated['image_tablet'],
            $validated['image_mobile'],
            $validated['remove_image_desktop'],
            $validated['remove_image_tablet'],
            $validated['remove_image_mobile'],
        );

        // معالجة الصور الثلاث
        foreach (['desktop', 'tablet', 'mobile'] as $device) {
            $inputName  = "image_{$device}";           // image_desktop
            $columnName = "image_url_{$device}";       // image_url_desktop
            $removeName = "remove_image_{$device}";    // remove_image_desktop

            // (أ) رفع صورة جديدة → احذف القديمة واحفظ الجديدة
            if ($request->hasFile($inputName)) {
                $this->deleteImage($banner->{$columnName});
                $validated[$columnName] = $this->uploadImage(
                    $request->file($inputName), 'banners'
                );
            }
            // (ب) المستخدم فعّل "حذف الصورة" → احذفها واجعل الحقل null
            elseif ($request->boolean($removeName)) {
                $this->deleteImage($banner->{$columnName});
                $validated[$columnName] = null;
            }
            // (ج) لا رفع ولا حذف → اترك القيمة القديمة كما هي
        }

        $validated['is_active'] = $request->boolean('is_active', false);

        $banner->update($validated);

        return redirect()->route('admin.banners.index')
            ->with('success', "تم تحديث البنر «{$banner->title}» بنجاح");
    }

    /* ═══════════════════════════════════════════════════════════════
     |  TOGGLE — تبديل حالة البنر (نشط/معطل)
     ═══════════════════════════════════════════════════════════════ */
    public function toggle(Banner $banner): RedirectResponse
    {
        if (! $banner->is_active
            && Banner::where('is_active', true)->count() >= self::MAX_ACTIVE) {
            return back()->with('error',
                'تم الوصول للحد الأقصى للبنرات النشطة (' . self::MAX_ACTIVE . ' بنر)');
        }

        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', 'تم تغيير حالة البنر');
    }

    /* ═══════════════════════════════════════════════════════════════
     |  DESTROY — حذف البنر مع الصور المرتبطة
     ═══════════════════════════════════════════════════════════════ */
    public function destroy(Banner $banner): RedirectResponse
    {
        $this->deleteImage($banner->image_url_desktop);
        $this->deleteImage($banner->image_url_tablet);
        $this->deleteImage($banner->image_url_mobile);

        $banner->delete();

        return redirect()->route('admin.banners.index')
            ->with('success', 'تم حذف البنر');
    }

    /* ═══════════════════════════════════════════════════════════════
     |  STATS — إحصائيات البنر
     ═══════════════════════════════════════════════════════════════ */
public function stats(Banner $banner): View
{
    $banner->load('stats');

    // سجلات الصفحة الحالية (لجدول البيانات)
    $stats = $banner->stats()->orderByDesc('date')->paginate(30);

    // الإجماليات الكاملة (لكل البطاقات العلوية)
    $totals = $banner->stats()
        ->selectRaw('
            COALESCE(SUM(impressions), 0)       as impressions,
            COALESCE(SUM(clicks), 0)            as clicks,
            COALESCE(SUM(orders_generated), 0)  as orders,
            COALESCE(SUM(revenue_generated), 0) as revenue
        ')
        ->first();

    // إحصائية اليوم (whereDate بدل where)
    $todayStat = $banner->stats()->whereDate('date', today())->first();

    // ═══ بيانات الرسم البياني — كل السجلات (بدون pagination) ═══
    // نأخذ آخر 90 يوم فقط لتجنب ثقل الرسم
    $chartData = $banner->stats()
        ->where('date', '>=', now()->subDays(90))
        ->orderBy('date')
        ->get();

    $chartImpressions = $chartData->mapWithKeys(
        fn($s) => [$s->date->format('Y-m-d') => (int) $s->impressions]
    )->toArray();

    $chartClicks = $chartData->mapWithKeys(
        fn($s) => [$s->date->format('Y-m-d') => (int) $s->clicks]
    )->toArray();

    return view('admin.banners.stats', compact(
        'banner',
        'stats',
        'totals',
        'todayStat',
        'chartImpressions',
        'chartClicks'
    ));
}

    /* ═══════════════════════════════════════════════════════════════
     |  HELPERS — رفع وحذف الصور
     ═══════════════════════════════════════════════════════════════ */

    /**
     * رفع صورة إلى public/uploads/banners
     * يرجع المسار النسبي: banners/filename.jpg
     */
    private function uploadImage($file, string $folder): string
    {
        $destinationPath = public_path('uploads/' . $folder);

        if (! File::isDirectory($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true, true);
        }

        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move($destinationPath, $filename);

        return $folder . '/' . $filename;
    }

    /**
     * حذف صورة من public/uploads إذا كانت موجودة
     */
    private function deleteImage(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        $fullPath = public_path('uploads/' . $path);

        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}