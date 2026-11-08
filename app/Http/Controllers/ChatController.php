<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Conversation;
use App\Models\Product;
use App\Services\ChatService;
use App\Services\Navigation\NavigationDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function __construct(
        protected ChatService $chatService
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // 🧠 HELPER — العدادات الحيّة
    // ═══════════════════════════════════════════════════════════════

    protected function freshCounts(): array
    {
        NavigationDataService::bustCache();

        return app(NavigationDataService::class)->getCounts(auth()->user());
    }

    // ═══════════════════════════════════════════════════════════════
    // 📋 INDEX — قائمة المحادثات
    // ═══════════════════════════════════════════════════════════════

    public function index(): View
    {
        $user = auth()->user();

        if ($user->customer) {
            $conversations = $this->chatService->getCustomerConversations($user->customer);
        } elseif ($user->branch) {
            $conversations = $this->chatService->getBranchConversations($user->branch);
        } else {
            abort(403, 'غير مصرح لك بالوصول');
        }

        return view('chat.index', compact('conversations'));
    }

    // ═══════════════════════════════════════════════════════════════
    // 👁️ SHOW — عرض محادثة
    // ═══════════════════════════════════════════════════════════════

    public function show(Conversation $conversation): View
    {
        $user = auth()->user();

        // ═══ التحقق من الصلاحية ═══
        $isOwner =
            ($user->customer && $conversation->customer_id === $user->customer->id) ||
            ($user->branch   && $conversation->branch_id   === $user->branch->id)   ||
            $user->isAdmin();

        if (!$isOwner) {
            abort(403);
        }

        $conversation->load(['messages', 'customer.user', 'branch.user']);

        // ═══ تعليم الرسائل كمقروءة ═══
        $readerType = $user->customer ? 'customer' : 'branch';
        $this->chatService->markAsRead($conversation, $readerType);

        // ✅ إبطال الكاش (لأن unread_count انخفض)
        NavigationDataService::bustCache();

        return view('chat.show', compact('conversation'));
    }

    // ═══════════════════════════════════════════════════════════════
    // ➕ START FROM PRODUCT — بدء محادثة من منتج
    // ═══════════════════════════════════════════════════════════════

    public function startFromProduct(Request $request, Product $product): RedirectResponse
    {
        $customer = auth()->user()->customer;
        if (!$customer) {
            return redirect()->route('login')->with('error', 'سجل دخولك أولاً');
        }

        $branch = $product->branch;

        $conversation = $this->chatService->startConversation(
            $customer,
            $branch,
            'product',
            $product->id,
            'استفسار عن: ' . $product->name
        );

        return redirect()->route('chat.show', $conversation);
    }

    // ═══════════════════════════════════════════════════════════════
    // ➕ START FROM STORE — بدء محادثة من متجر
    // ═══════════════════════════════════════════════════════════════

    public function startFromStore(Request $request, Branch $branch): RedirectResponse
    {
        $customer = auth()->user()->customer;
        if (!$customer) {
            return redirect()->route('login')->with('error', 'سجل دخولك أولاً');
        }

        $conversation = $this->chatService->startConversation(
            $customer,
            $branch,
            'general',
            null,
            'استفسار عام'
        );

        return redirect()->route('chat.show', $conversation);
    }

    // ═══════════════════════════════════════════════════════════════
    // 🚫 BLOCK — حظر محادثة (Web + AJAX)
    // ═══════════════════════════════════════════════════════════════

    public function block(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        $blockerType = $user->customer ? 'customer' : 'branch';

        // ═══ التحقق من الصلاحية ═══
        $isOwner =
            ($user->customer && $conversation->customer_id === $user->customer->id) ||
            ($user->branch   && $conversation->branch_id   === $user->branch->id);

        if (!$isOwner) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'غير مصرح'], 403);
            }
            abort(403);
        }

        try {
            $this->chatService->block($conversation, $blockerType);
            $conversation->refresh();

            if ($request->expectsJson()) {
                return response()->json([
                    'success'         => true,
                    'message'         => 'تم حظر المحادثة',
                    'conversation_id' => $conversation->id,
                    'is_blocked'      => true,
                    'counts'          => $this->freshCounts(),
                ]);
            }

            return back()->with('success', 'تم حظر المحادثة');

        } catch (\Throwable $e) {
            Log::error('Failed to block conversation', [
                'user_id'         => $user->id,
                'conversation_id' => $conversation->id,
                'error'           => $e->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل الحظر',
                ], 500);
            }

            return back()->with('error', 'فشل الحظر');
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 🔓 UNBLOCK — إلغاء الحظر (Web + AJAX)
    // ═══════════════════════════════════════════════════════════════

    public function unblock(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        $blockerType = $user->customer ? 'customer' : 'branch';

        // ═══ التحقق من الصلاحية ═══
        $isOwner =
            ($user->customer && $conversation->customer_id === $user->customer->id) ||
            ($user->branch   && $conversation->branch_id   === $user->branch->id);

        if (!$isOwner) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'غير مصرح'], 403);
            }
            abort(403);
        }

        try {
            if ($blockerType === 'customer') {
                $conversation->update(['is_blocked_by_customer' => false]);
            } else {
                $conversation->update(['is_blocked_by_branch' => false]);
            }

            $conversation->refresh();

            if ($request->expectsJson()) {
                return response()->json([
                    'success'         => true,
                    'message'         => 'تم إلغاء الحظر',
                    'conversation_id' => $conversation->id,
                    'is_blocked'      => false,
                    'counts'          => $this->freshCounts(),
                ]);
            }

            return back()->with('success', 'تم إلغاء الحظر');

        } catch (\Throwable $e) {
            Log::error('Failed to unblock conversation', [
                'user_id'         => $user->id,
                'conversation_id' => $conversation->id,
                'error'           => $e->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل إلغاء الحظر',
                ], 500);
            }

            return back()->with('error', 'فشل إلغاء الحظر');
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 📩 SEND MESSAGE — إرسال رسالة (Web + AJAX)
    // ═══════════════════════════════════════════════════════════════

    public function sendMessage(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        // ═══ التحقق من الصلاحية ═══
        $isOwner =
            ($user->customer && $conversation->customer_id === $user->customer->id) ||
            ($user->branch   && $conversation->branch_id   === $user->branch->id)   ||
            $user->isAdmin();

        if (!$isOwner) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'غير مصرح'], 403);
            }
            abort(403);
        }

        // ═══ التحقق من الحظر ═══
        $blockerType = $user->customer ? 'customer' : 'branch';
        $isBlocked   = $user->customer
            ? $conversation->is_blocked_by_customer
            : $conversation->is_blocked_by_branch;

        if ($isBlocked) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'المحادثة محظورة — ألغِ الحظر أولاً',
                ], 422);
            }
            return back()->with('error', 'المحادثة محظورة');
        }

        // ═══ التحقق من المدخلات ═══
        $validated = $request->validate([
            'content'    => 'nullable|string|max:2000',
            'attachment' => 'nullable|image|max:5120',
        ], [
            'content.max'    => 'الرسالة طويلة جداً',
            'attachment.max' => 'حجم الصورة يجب ألا يتجاوز 5MB',
        ]);

        if (empty($validated['content']) && !$request->hasFile('attachment')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'اكتب رسالتك أو أرفق صورة',
                ], 422);
            }
            return back()->with('error', 'اكتب رسالتك');
        }

        // ═══ رفع المرفق ═══
        $attachments = [];
        if ($request->hasFile('attachment')) {
            try {
                $path = $request->file('attachment')->store('chat', 'public');
                $attachments[] = asset('storage/' . $path);
            } catch (\Throwable $e) {
                Log::error('Failed to upload chat attachment', [
                    'conversation_id' => $conversation->id,
                    'error'           => $e->getMessage(),
                ]);

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'فشل رفع الصورة',
                    ], 500);
                }
                return back()->with('error', 'فشل رفع الصورة');
            }
        }

        // ═══ الإرسال ═══
        try {
            $senderType = $user->customer ? 'customer' : ($user->branch ? 'branch' : 'admin');
            $senderId   = $user->customer?->id ?? $user->branch?->id ?? $user->id;

            $message = $this->chatService->sendMessage(
                $conversation,
                $validated['content'] ?? '',
                $senderType,
                $senderId,
                $request->hasFile('attachment') ? 'image' : 'text',
                $attachments
            );

            // ✅ استجابة AJAX
            if ($request->expectsJson()) {
                $isMine = ($user->customer && $senderType === 'customer')
                       || ($user->branch   && $senderType === 'branch');

                $senderName = $isMine
                    ? 'أنت'
                    : ($user->customer
                        ? ($conversation->branch->store->name ?? $conversation->branch->user->full_name)
                        : $conversation->customer->user->full_name);

                $senderAvatar = $isMine
                    ? $user->avatar_url
                    : ($user->customer
                        ? $conversation->branch->user->avatar_url
                        : $conversation->customer->user->avatar_url);

                return response()->json([
                    'success' => true,
                    'message' => 'تم إرسال الرسالة',
                    'data'    => [
                        'id'            => $message->id,
                        'content'       => $message->content ?? '',
                        'attachments'   => $message->attachments ?? [],
                        'type'          => $message->type,
                        'created_at'    => $message->created_at->format('h:i A'),
                        'is_mine'       => $isMine,
                        'sender_name'   => $senderName,
                        'sender_avatar' => $senderAvatar,
                    ],
                    'counts'  => $this->freshCounts(),
                ], 201);
            }

            return back()->with('success', 'تم إرسال الرسالة');

        } catch (\Throwable $e) {
            Log::error('Failed to send chat message', [
                'user_id'         => $user->id,
                'conversation_id' => $conversation->id,
                'error'           => $e->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'فشل الإرسال',
                ], 500);
            }

            return back()->with('error', $e->getMessage());
        }
    }
}