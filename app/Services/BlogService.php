<?php
// app/Services/BlogService.php

namespace App\Services;

use App\Models\BlogPost;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BlogService
{
    /**
     * إنشاء مقال جديد مع ربط الوسوم.
     */
    public function create(array $data): BlogPost
    {
        $data['slug'] = $data['slug'] ?? Str::slug($data['title']);

        $post = BlogPost::create($data);

        if (isset($data['tags']) && is_array($data['tags'])) {
            $post->tags()->sync($data['tags']);
        }

        return $post;
    }

    /**
     * تحديث مقال مع ربط الوسوم.
     */
    public function update(BlogPost $post, array $data): BlogPost
    {
        $post->update($data);

        if (isset($data['tags'])) {
            $post->tags()->sync($data['tags']);
        }

        return $post;
    }

    /**
     * جلب المقالات المنشورة مع Pagination.
     */
    public function getPublishedPaginated(int $perPage = 10): LengthAwarePaginator
    {
        return BlogPost::with(['category', 'tags'])
            ->published()
            ->orderBy('published_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * جلب مقال منشور عبر Slug.
     */
    public function getBySlug(string $slug): ?BlogPost
    {
        return BlogPost::with(['category', 'tags', 'creator'])
            ->published()
            ->where('slug', $slug)
            ->first();
    }

    /**
     * زيادة عدد المشاهدات.
     */
    public function incrementViews(BlogPost $post): void
    {
        $post->increment('views_count');
    }
}