<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Branch;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function __construct(protected ChatService $chatService) {}

    /**
     * عرض قائمة محادثات المستخدم (عميل أو فرع).
     */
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
public function block(Conversation $conversation): RedirectResponse
{
    $user = auth()->user();
    $blockerType = $user->customer ? 'customer' : 'branch';
    $this->chatService->block($conversation, $blockerType);
    return back()->with('success', 'تم حظر المحادثة');
}

public function unblock(Conversation $conversation): RedirectResponse
{
    $user = auth()->user();
    // نمرر نفس النوع لإزالة الحظر
    $blockerType = $user->customer ? 'customer' : 'branch';
    // لكن خدمة block لا تدعم unblock، يمكن إضافة طريقة unblock
    // سنعدل الخدمة أو ننفذ مباشرة
    if ($blockerType === 'customer') {
        $conversation->update(['is_blocked_by_customer' => false]);
    } else {
        $conversation->update(['is_blocked_by_branch' => false]);
    }
    return back()->with('success', 'تم إلغاء الحظر');
}
    /**
     * عرض محادثة محددة.
     */
    public function show(Conversation $conversation): View
    {
        $user = auth()->user();

        if (
            ($user->customer && $conversation->customer_id === $user->customer->id) ||
            ($user->branch && $conversation->branch_id === $user->branch->id) ||
            $user->isAdmin()
        ) {
            $conversation->load(['messages', 'customer.user', 'branch.user']);

            $readerType = $user->customer ? 'customer' : 'branch';
            $this->chatService->markAsRead($conversation, $readerType);

            return view('chat.show', compact('conversation'));
        }

        abort(403);
    }

    /**
     * بدء محادثة من صفحة منتج.
     */
    public function startFromProduct(Request $request, Product $product): RedirectResponse
    {
        $customer = auth()->user()->customer;
        if (!$customer) return redirect()->route('login')->with('error', 'سجل دخولك أولاً');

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

    /**
     * بدء محادثة من صفحة متجر.
     */
    public function startFromStore(Request $request, Branch $branch): RedirectResponse
    {
        $customer = auth()->user()->customer;
        if (!$customer) return redirect()->route('login')->with('error', 'سجل دخولك أولاً');

        $conversation = $this->chatService->startConversation(
            $customer,
            $branch,
            'general',
            null,
            'استفسار عام'
        );

        return redirect()->route('chat.show', $conversation);
    }

    /**
     * إرسال رسالة.
     */
    public function sendMessage(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = auth()->user();
        $senderType = $user->customer ? 'customer' : ($user->branch ? 'branch' : 'admin');
        $senderId = $user->customer?->id ?? $user->branch?->id ?? $user->id;

        $request->validate([
            'content' => 'required|string|max:2000',
            'attachment' => 'nullable|image|max:5120',
        ], [
            'content.required' => 'اكتب رسالتك',
            'content.max' => 'الرسالة طويلة جداً',
            'attachment.max' => 'حجم الصورة يجب ألا يتجاوز 5MB',
        ]);

        $attachments = [];
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('chat', 'public');
            $attachments[] = asset('storage/' . $path);
        }

        try {
            $this->chatService->sendMessage(
                $conversation,
                $request->content,
                $senderType,
                $senderId,
                'text',
                $attachments
            );

            return back()->with('success', 'تم إرسال الرسالة');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}