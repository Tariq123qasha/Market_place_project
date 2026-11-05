<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\ReviewReport;
use App\Models\ReviewVote;
use Illuminate\Pagination\LengthAwarePaginator;

class ReviewService
{
    public function __construct(
        protected ContentModerationService $moderationService
    ) {}

    /**
     * إنشاء مراجعة جديدة.
     */
    public function create(int $productId, int $customerId, array $data): Review
    {
        $existing = Review::where('product_id', $productId)
            ->where('customer_id', $customerId)
            ->first();

        if ($existing) {
            throw new \Exception('لقد قمت بتقييم هذا المنتج مسبقاً. يمكنك تعديل تقييمك.');
        }

        $hasPurchased = OrderItem::where('product_id', $productId)
            ->whereHas('subOrder.order', function ($q) use ($customerId) {
                $q->where('customer_id', $customerId)
                    ->where('status', 'delivered');
            })
            ->exists();

        $moderation = $this->moderationService->moderate(
            ($data['title'] ?? '') . ' ' . ($data['content'] ?? '')
        );

        $status = $moderation['is_clean']
            ? 'approved'
            : ($moderation['action'] === 'reject' ? 'rejected' : 'pending');

        return Review::create([
            'product_id' => $productId,
            'customer_id' => $customerId,
            'order_item_id' => $data['order_item_id'] ?? null,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'content' => $data['content'] ?? null,
            'quality_rating' => $data['quality_rating'] ?? null,
            'value_rating' => $data['value_rating'] ?? null,
            'accuracy_rating' => $data['accuracy_rating'] ?? null,
            'pros' => $data['pros'] ?? null,
            'cons' => $data['cons'] ?? null,
            'images' => $data['images'] ?? null,
            'is_verified_purchase' => $hasPurchased,
            'status' => $status,
        ]);
    }

    /**
     * جلب مراجعات المنتج.
     */
    public function getProductReviews(int $productId, array $filters = []): LengthAwarePaginator
    {
        $query = Review::with(['customer.user', 'replies'])
            ->where('product_id', $productId)
            ->approved();

        if (isset($filters['rating'])) {
            $query->where('rating', $filters['rating']);
        }

        if (isset($filters['with_images']) && $filters['with_images']) {
            $query->whereNotNull('images');
        }

        $sort = $filters['sort'] ?? 'helpful';

        $query = match ($sort) {
            'newest' => $query->latest(),
            'highest' => $query->orderByDesc('rating'),
            'lowest' => $query->orderBy('rating'),
            default => $query->orderByDesc('helpful_count')->latest(),
        };

        return $query->paginate(10);
    }

    /**
     * التصويت على مراجعة (مفيد/غير مفيد).
     */
    public function vote(Review $review, int $customerId, string $voteType): void
    {
        if ($review->customer_id === $customerId) {
            throw new \Exception('لا يمكنك التصويت على مراجعتك');
        }

        $existing = ReviewVote::where('review_id', $review->id)
            ->where('customer_id', $customerId)
            ->first();

        if ($existing && $existing->vote_type === $voteType) {
            return; // نفس التصويت، لا تغيير
        }

        if ($existing) {
            // إلغاء التصويت السابق
            if ($existing->vote_type === 'helpful') {
                $review->decrement('helpful_count');
            } else {
                $review->decrement('not_helpful_count');
            }
            $existing->delete();
        }

        ReviewVote::create([
            'review_id' => $review->id,
            'customer_id' => $customerId,
            'vote_type' => $voteType,
        ]);

        if ($voteType === 'helpful') {
            $review->increment('helpful_count');
        } else {
            $review->increment('not_helpful_count');
        }
    }

    /**
     * إضافة رد على مراجعة.
     */
    public function reply(Review $review, string $replierType, int $replierId, string $content): ReviewReply
    {
        return ReviewReply::create([
            'review_id' => $review->id,
            'replier_type' => $replierType,
            'replier_id' => $replierId,
            'content' => $content,
            'status' => 'published',
        ]);
    }

    /**
     * الإبلاغ عن مراجعة.
     */
    public function report(Review $review, ?int $customerId, string $reason, ?string $details = null): ReviewReport
    {
        return ReviewReport::create([
            'review_id' => $review->id,
            'reported_by' => $customerId,
            'reason' => $reason,
            'reason_details' => $details,
            'status' => 'pending',
        ]);
    }
}