<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ReviewReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewManagementController extends Controller
{
    /**
     * عرض جميع المراجعات.
     */
    public function index(Request $request): View
    {
        $reviews = Review::with(['product', 'customer.user', 'reports'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->rating, fn($q) => $q->where('rating', $request->rating))
            ->when($request->search, fn($q) => $q->where('content', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return view('admin.reviews.index', compact('reviews'));
    }

    /**
     * الموافقة على مراجعة.
     */
    public function approve(Review $review): RedirectResponse
    {
        $review->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'تمت الموافقة على المراجعة');
    }

    /**
     * رفض مراجعة.
     */
    public function reject(Request $request, Review $review): RedirectResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $review->update([
            'status' => 'rejected',
            'rejection_reason' => $request->reason,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'تم رفض المراجعة');
    }

    /**
     * إخفاء مراجعة.
     */
    public function hide(Review $review): RedirectResponse
    {
        $review->update(['status' => 'hidden']);
        return back()->with('success', 'تم إخفاء المراجعة');
    }

    /**
     * حذف مراجعة.
     */
    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();
        return back()->with('success', 'تم حذف المراجعة');
    }

    /**
     * عرض بلاغات المراجعات.
     */
    public function reports(): View
    {
        $reports = ReviewReport::with(['review.product', 'review.customer.user'])
            ->where('status', 'pending')
            ->latest()
            ->paginate(20);

        return view('admin.reviews.reports', compact('reports'));
    }

    /**
     * معالجة بلاغ.
     */
    public function handleReport(Request $request, ReviewReport $report): RedirectResponse
    {
        $request->validate([
            'action' => 'required|in:review_hidden,review_deleted,warning_sent,dismissed',
        ]);

        $report->update([
            'status' => 'action_taken',
            'handled_by' => auth()->id(),
            'handled_at' => now(),
            'action_taken' => $request->action,
        ]);

        if ($request->action === 'review_hidden') {
            $report->review->update(['status' => 'hidden']);
        } elseif ($request->action === 'review_deleted') {
            $report->review->delete();
        }

        return back()->with('success', 'تمت معالجة البلاغ');
    }
}