<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Notifications\NewReviewNotification;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ReviewController extends Controller
{
    public function __construct(protected ReviewService $reviewService) {}

    /**
     * عرض صفحة المنتج مع المراجعات (يمكن دمجها في ProductController).
     */
    public function index(Product $product, Request $request)
    {
        $reviews = $this->reviewService->getProductReviews($product->id, $request->all());
        return view('reviews.index', compact('product', 'reviews'));
    }

    /**
     * حفظ مراجعة جديدة.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $customer = auth()->user()->customer;

        if (!$customer) {
            return back()->with('error', 'يجب تسجيل الدخول كعميل');
        }

        // ✅ التحقق من صحة البيانات أولاً
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|min:10|max:150',
            'content' => 'nullable|string|min:50|max:2000',
            'pros' => 'nullable|string|max:500',
            'cons' => 'nullable|string|max:500',
            'images.*' => 'nullable|image|max:2048',
        ], [
            'rating.required' => 'التقييم مطلوب',
            'content.min' => 'نص المراجعة يجب ألا يقل عن 50 حرفاً',
            'content.max' => 'نص المراجعة يجب ألا يزيد عن 2000 حرف',
        ]);

        try {
            // ✅ رفع الصور إن وجدت
            $images = [];
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $path = $image->store('reviews', 'public');
                    $images[] = asset('storage/' . $path);
                }
            }

            // ✅ إنشاء المراجعة
            $review = $this->reviewService->create($product->id, $customer->id, [
                'rating' => $validated['rating'],
                'title' => $validated['title'] ?? null,
                'content' => $validated['content'] ?? null,
                'pros' => $validated['pros'] ?? null,
                'cons' => $validated['cons'] ?? null,
                'images' => $images ?: null,
                'quality_rating' => $request->quality_rating,
                'value_rating' => $request->value_rating,
                'accuracy_rating' => $request->accuracy_rating,
                'order_item_id' => $request->order_item_id,
            ]);

            // ✅ إطلاق الحدث
            event(new \App\Events\ReviewCreated($review));

            // ✅ إرسال إشعار مباشر للفرع
            try {
                $branchUser = $review->product?->branch?->user;
                if ($branchUser) {
                    $branchUser->notify(new NewReviewNotification($review));
                }
            } catch (\Exception $e) {
                Log::error('Failed to send direct review notification: ' . $e->getMessage());
            }

            return back()->with('success', 'تم نشر مراجعتك بنجاح');
        } catch (\Exception $e) {
            // ✅ إظهار الخطأ مؤقتًا للتشخيص
            dd($e->getMessage());

            // ✅ تسجيل الخطأ في السجل (للإنتاج)
            Log::error('Failed to store review: ' . $e->getMessage(), [
                'product_id' => $product->id,
                'customer_id' => $customer->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * تعديل مراجعة (خلال 48 ساعة فقط).
     */
    public function update(Request $request, Review $review): RedirectResponse
    {
        if ($review->customer_id !== auth()->user()->customer?->id) {
            abort(403);
        }

        if ($review->created_at->diffInHours(now()) > 48) {
            return back()->with('error', 'انتهت مهلة تعديل المراجعة (48 ساعة)');
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|min:10|max:150',
            'content' => 'nullable|string|min:50|max:2000',
        ]);

        $review->update([
            'rating' => $request->rating,
            'title' => $request->title,
            'content' => $request->content,
            'edited_at' => now(),
        ]);

        return back()->with('success', 'تم تحديث مراجعتك');
    }

    /**
     * حذف مراجعة من قبل العميل.
     */
    public function destroy(Review $review): RedirectResponse
    {
        if ($review->customer_id !== auth()->user()->customer?->id) {
            abort(403);
        }

        $review->delete();
        return back()->with('success', 'تم حذف مراجعتك');
    }

    /**
     * التصويت على مراجعة (مفيد/غير مفيد).
     */
    public function vote(Request $request, Review $review): RedirectResponse
    {
        $customer = auth()->user()->customer;
        if (!$customer) {
            return back()->with('error', 'يجب تسجيل الدخول');
        }

        $voteType = $request->vote_type;

        try {
            $this->reviewService->vote($review, $customer->id, $voteType);
            return back()->with('success', 'تم تسجيل تصويتك');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * الإبلاغ عن مراجعة.
     */
    public function report(Request $request, Review $review): RedirectResponse
    {
        $customer = auth()->user()?->customer;

        if ($customer && $review->customer_id === $customer->id) {
            return back()->with('error', 'لا يمكنك الإبلاغ عن مراجعتك');
        }

        $request->validate([
            'reason' => 'required|in:inappropriate_language,fake_review,spam,offensive_images,personal_info,other',
            'details' => 'nullable|string|max:500',
        ]);

        $this->reviewService->report(
            $review,
            $customer?->id,
            $request->reason,
            $request->details
        );

        return back()->with('success', 'تم استلام بلاغك وسيتم مراجعته');
    }
}