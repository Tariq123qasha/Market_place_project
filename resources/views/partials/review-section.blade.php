{{-- ═══════════════════════════════════════════════════════════
     Reviews Section — 2025 Edition
═══════════════════════════════════════════════════════════ --}}
<div class="mt-6 sm:mt-8 bg-white rounded-2xl md:rounded-3xl p-4 sm:p-6 border border-slate-200/70 shadow-sm">

    {{-- Header --}}
    <h3 class="text-lg sm:text-xl md:text-2xl font-bold mb-5 flex items-center gap-2 text-slate-900">
        <span class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center shrink-0">
            <i class="fas fa-star text-white text-sm"></i>
        </span>
        تقييمات ومراجعات
    </h3>

    {{-- Rating Summary --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 mb-6">
        <div class="text-center bg-gradient-to-br from-slate-50 to-slate-100 border border-slate-200/70 rounded-2xl p-4 sm:p-5">
            <p class="text-4xl sm:text-5xl font-black text-indigo-600 tabular-nums leading-none">
                {{ number_format($ratingSummary->average_rating ?? 0, 1) }}
            </p>
            <div class="text-amber-400 text-base sm:text-xl my-2">
                @for($i = 1; $i <= 5; $i++)
                    <i class="fas fa-star{{ $i <= round($ratingSummary->average_rating ?? 0) ? '' : ' text-slate-300' }}"></i>
                @endfor
            </div>
            <p class="text-[11px] sm:text-xs text-slate-500 font-bold tabular-nums">
                ({{ $ratingSummary->total_reviews ?? 0 }} مراجعة)
            </p>
        </div>

        <div class="md:col-span-2 space-y-1.5">
            @for($i = 5; $i >= 1; $i--)
                @php
                    $count = match($i) {
                        5 => $ratingSummary->five_star_count ?? 0,
                        4 => $ratingSummary->four_star_count ?? 0,
                        3 => $ratingSummary->three_star_count ?? 0,
                        2 => $ratingSummary->two_star_count ?? 0,
                        1 => $ratingSummary->one_star_count ?? 0,
                        default => 0,
                    };
                    $percent = match($i) {
                        5 => $ratingSummary->five_star_percent ?? 0,
                        4 => $ratingSummary->four_star_percent ?? 0,
                        3 => $ratingSummary->three_star_percent ?? 0,
                        2 => $ratingSummary->two_star_percent ?? 0,
                        1 => $ratingSummary->one_star_percent ?? 0,
                        default => 0,
                    };
                @endphp
                <div class="flex items-center gap-2 text-[11px] sm:text-xs">
                    <span class="w-8 text-slate-700 font-bold inline-flex items-center gap-0.5">
                        {{ $i }} <i class="fas fa-star text-amber-400 text-[9px]"></i>
                    </span>
                    <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden">
                        <div class="bg-gradient-to-r from-amber-400 to-orange-500 h-full rounded-full transition-[width] duration-500"
                             style="width: {{ $percent }}%"></div>
                    </div>
                    <span class="w-8 text-slate-500 text-end font-bold tabular-nums">{{ $count }}</span>
                </div>
            @endfor
        </div>
    </div>

    {{-- Reviews List --}}
    @forelse($reviews as $review)
    <div class="border-t border-slate-100 py-4 sm:py-5 first:border-t-0">
        <div class="flex items-center gap-2 mb-2 flex-wrap">
            <span class="font-bold text-slate-900 text-xs sm:text-sm">{{ $review->customer->user->full_name }}</span>
            @if($review->is_verified_purchase)
            <span class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-bold inline-flex items-center gap-1">
                <i class="fas fa-check-circle text-[8px]"></i>
                شراء موثوق
            </span>
            @endif
            <span class="text-amber-400 text-[10px] sm:text-xs">
                @for($i = 1; $i <= 5; $i++)
                    <i class="fas fa-star {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-300' }}"></i>
                @endfor
            </span>
            <span class="text-[10px] sm:text-xs text-slate-400">{{ $review->created_at->diffForHumans() }}</span>
        </div>

        @if($review->title)
        <h4 class="font-bold text-slate-900 text-sm mb-1">{{ $review->title }}</h4>
        @endif

        <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">{{ $review->content }}</p>

        @if($review->images)
        <div class="flex gap-2 mt-2 flex-wrap">
            @foreach($review->images as $image)
            <img src="{{ $image }}" alt="صورة المراجعة"
                 class="w-16 h-16 sm:w-20 sm:h-20 object-cover rounded-lg border border-slate-200">
            @endforeach
        </div>
        @endif

        {{-- Actions --}}
        <div class="flex items-center gap-3 mt-3 flex-wrap">
            <form action="{{ route('reviews.vote', $review) }}" method="POST" class="inline">
                @csrf
                <input type="hidden" name="vote_type" value="helpful">
                <button type="submit"
                        class="inline-flex items-center gap-1 min-h-[32px] px-2.5 text-[11px] sm:text-xs text-slate-500 hover:text-emerald-600 font-bold rounded-lg hover:bg-emerald-50 transition-colors duration-150">
                    <i class="fas fa-thumbs-up text-[10px]"></i>
                    مفيد ({{ $review->helpful_count }})
                </button>
            </form>

            <form action="{{ route('reviews.vote', $review) }}" method="POST" class="inline">
                @csrf
                <input type="hidden" name="vote_type" value="not_helpful">
                <button type="submit"
                        class="inline-flex items-center gap-1 min-h-[32px] px-2.5 text-[11px] sm:text-xs text-slate-500 hover:text-rose-600 font-bold rounded-lg hover:bg-rose-50 transition-colors duration-150">
                    <i class="fas fa-thumbs-down text-[10px]"></i>
                    غير مفيد ({{ $review->not_helpful_count }})
                </button>
            </form>

            <button type="button"
                    onclick="document.getElementById('report-{{ $review->id }}').classList.toggle('hidden')"
                    class="inline-flex items-center gap-1 min-h-[32px] px-2.5 text-[11px] sm:text-xs text-slate-500 hover:text-amber-600 font-bold rounded-lg hover:bg-amber-50 transition-colors duration-150">
                <i class="fas fa-flag text-[10px]"></i>
                إبلاغ
            </button>
        </div>

        {{-- Report Form --}}
        <div id="report-{{ $review->id }}" class="hidden mt-3">
            <form action="{{ route('reviews.report', $review) }}" method="POST" class="flex flex-wrap gap-2">
                @csrf
                <select name="reason"
                        class="flex-1 min-w-[160px] min-h-[40px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-lg text-xs text-slate-900 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 focus:bg-white outline-none transition-colors">
                    <option value="inappropriate_language">لغة غير لائقة</option>
                    <option value="fake_review">مراجعة مزيفة</option>
                    <option value="spam">بريد مزعج</option>
                    <option value="other">أخرى</option>
                </select>
                <button type="submit"
                        class="min-h-[40px] px-4 py-2 bg-gradient-to-l from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 text-white text-xs font-bold rounded-lg shadow-md shadow-rose-500/30 active:scale-95 transition-all">
                    إرسال
                </button>
            </form>
        </div>

        {{-- Replies --}}
        @foreach($review->replies as $reply)
        <div class="mt-3 ms-6 sm:ms-8 bg-slate-50 p-3 rounded-xl border border-slate-200/70">
            <p class="text-xs sm:text-sm font-bold text-slate-800 mb-1">
                {{ $reply->replier_type === 'branch' ? '🏪 رد الفرع:' : '👨‍💼 رد المشرف:' }}
            </p>
            <p class="text-xs sm:text-sm text-slate-600">{{ $reply->content }}</p>
        </div>
        @endforeach
    </div>
    @empty
    <p class="text-slate-500 text-center py-6 text-sm font-bold">لا توجد مراجعات بعد</p>
    @endforelse

    {{ $reviews->links() }}

    {{-- Write Review --}}
    @auth
    @if(auth()->user()->customer)
    <div class="mt-6 text-center">
        <button type="button"
                onclick="document.getElementById('review-form').classList.toggle('hidden')"
                class="inline-flex items-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
            <i class="fas fa-pen text-xs"></i>
            اكتب مراجعة
        </button>
    </div>

    <div id="review-form" class="hidden mt-4">
        <form action="{{ route('reviews.store', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-4 bg-slate-50/70 rounded-2xl p-4 sm:p-5 border border-slate-200/70" id="reviewForm">
            @csrf

            {{-- Stars --}}
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">تقييمك</label>
                <div class="flex gap-1 text-2xl sm:text-3xl" id="starRating">
                    @for($i = 1; $i <= 5; $i++)
                    <span class="star cursor-pointer text-slate-300 hover:text-amber-400 transition-colors duration-150" data-value="{{ $i }}">★</span>
                    @endfor
                </div>
                <input type="hidden" name="rating" id="ratingInput" value="0">
                <p class="text-rose-500 text-[11px] mt-1 hidden font-bold" id="ratingError">يرجى اختيار تقييم</p>
            </div>

            {{-- Title --}}
            <div>
                <label for="title" class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">عنوان المراجعة</label>
                <input type="text" name="title" id="title" placeholder="مثال: منتج ممتاز وأنصح به"
                       class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all @error('title') border-rose-400 @enderror">
                <p class="text-rose-500 text-[11px] mt-1 hidden font-bold" id="titleError">يرجى إدخال عنوان لا يقل عن 10 أحرف</p>
                @error('title')<p class="text-rose-500 text-[11px] mt-1 font-bold">{{ $message }}</p>@enderror
            </div>

            {{-- Content --}}
            <div>
                <label for="content" class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">مراجعتك</label>
                <textarea name="content" id="content" rows="4" placeholder="اكتب مراجعتك بالتفصيل..."
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none @error('content') border-rose-400 @enderror"></textarea>
                <p class="text-rose-500 text-[11px] mt-1 hidden font-bold" id="contentError">نص المراجعة يجب ألا يقل عن 50 حرفاً</p>
                @error('content')<p class="text-rose-500 text-[11px] mt-1 font-bold">{{ $message }}</p>@enderror
            </div>

            {{-- Images --}}
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">صور المراجعة (اختياري)</label>
                <input type="file" name="images[]" multiple accept="image/*"
                       class="w-full text-sm text-slate-600 file:me-3 file:min-h-[40px] file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-bold file:cursor-pointer hover:file:bg-indigo-100 transition-all">
                <div id="imagePreview" class="flex gap-2 mt-2 flex-wrap"></div>
            </div>

            <button type="submit"
                    class="inline-flex items-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                <i class="fas fa-paper-plane text-xs"></i>
                نشر المراجعة
            </button>
        </form>
    </div>
    @endif
    @endauth
</div>

{{-- JS — محفوظ حرفيًا --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    const stars = document.querySelectorAll('#starRating .star');
    const ratingInput = document.getElementById('ratingInput');
    const ratingError = document.getElementById('ratingError');
    const titleInput = document.getElementById('title');
    const contentInput = document.getElementById('content');
    const titleError = document.getElementById('titleError');
    const contentError = document.getElementById('contentError');
    const form = document.getElementById('reviewForm');
    const imageInput = document.querySelector('input[name="images[]"]');
    const imagePreview = document.getElementById('imagePreview');

    if (!form) return;

    stars.forEach(star => {
        star.addEventListener('click', function() {
            const value = this.dataset.value;
            ratingInput.value = value;
            ratingError.classList.add('hidden');
            stars.forEach(s => {
                if (s.dataset.value <= value) {
                    s.classList.remove('text-gray-300');
                    s.classList.add('text-yellow-400');
                } else {
                    s.classList.remove('text-yellow-400');
                    s.classList.add('text-gray-300');
                }
            });
        });
    });

    imageInput?.addEventListener('change', function() {
        imagePreview.innerHTML = '';
        const files = this.files;
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'w-16 h-16 sm:w-20 sm:h-20 object-cover rounded-lg border border-slate-200';
                    imagePreview.appendChild(img);
                };
                reader.readAsDataURL(file);
            }
        }
    });

    form.addEventListener('submit', function(e) {
        let valid = true;

        if (ratingInput.value === '0') {
            ratingError.classList.remove('hidden');
            valid = false;
        } else {
            ratingError.classList.add('hidden');
        }

        if (titleInput.value.trim().length < 10) {
            titleError.classList.remove('hidden');
            valid = false;
        } else {
            titleError.classList.add('hidden');
        }

        if (contentInput.value.trim().length < 50) {
            contentError.classList.remove('hidden');
            valid = false;
        } else {
            contentError.classList.add('hidden');
        }

        if (!valid) e.preventDefault();
    });
});
</script>