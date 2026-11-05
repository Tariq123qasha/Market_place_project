<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Notifications\ReviewReplyNotification;

class ReviewController extends Controller
{
    public function __construct(protected ReviewService $reviewService) {}

    /**
     * عرض مراجعات منتجات الفرع.
     */
    public function index(Request $request): View
    {
        $branch = auth()->user()->branch;

        $reviews = Review::with(['product', 'customer.user'])
            ->whereHas('product', fn($q) => $q->where('branch_id', $branch->id))
            ->when($request->rating, fn($q) => $q->where('rating', $request->rating))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        $stats = [
            'average' => Review::whereHas('product', fn($q) => $q->where('branch_id', $branch->id))->avg('rating') ?? 0,
            'total' => Review::whereHas('product', fn($q) => $q->where('branch_id', $branch->id))->count(),
        ];

        return view('branch.reviews.index', compact('reviews', 'stats'));
    }

    /**
     * الرد على مراجعة.
     */
    public function reply(Request $request, Review $review): RedirectResponse
    {
        $branch = auth()->user()->branch;

        if ($review->product->branch_id !== $branch->id) {
            abort(403);
        }

        $request->validate([
            'content' => 'required|string|min:5|max:1000',
        ]);

        $reply = $this->reviewService->reply(
            $review,
            'branch',
            $branch->id,
            $request->content
        );

        event(new \App\Events\ReviewReplyAdded($reply));
  $customerUser = $reply->review?->customer?->user;
            if ($customerUser) {
                $customerUser->notify(new ReviewReplyNotification($reply));
            }
        return back()->with('success', 'تم نشر ردك');
    }
    

    /**
     * الإبلاغ عن مراجعة غير لائقة.
     */
    public function report(Request $request, Review $review): RedirectResponse
    {
        $branch = auth()->user()->branch;

        if ($review->product->branch_id !== $branch->id) {
            abort(403);
        }

        $this->reviewService->report(
            $review,
            null,
            $request->reason,
            $request->details
        );

        return back()->with('success', 'تم إرسال البلاغ');
    }
}