<?php

namespace App\Services;

use App\Enums\ConversationStatus;
use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * بدء محادثة جديدة أو إرجاع محادثة موجودة.
     */
    public function startConversation(
        Customer $customer,
        Branch $branch,
        ?string $contextType = null,
        ?int $contextId = null,
        ?string $subject = null
    ): Conversation {
        // البحث عن محادثة مفتوحة بنفس السياق
        $existing = Conversation::where('customer_id', $customer->id)
            ->where('branch_id', $branch->id)
            ->where('context_type', $contextType)
            ->where('context_id', $contextId)
            ->where('status', ConversationStatus::OPEN->value)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($customer, $branch, $contextType, $contextId, $subject) {
            $conversation = Conversation::create([
                'customer_id' => $customer->id,
                'branch_id' => $branch->id,
                'subject' => $subject,
                'context_type' => $contextType,
                'context_id' => $contextId,
                'status' => ConversationStatus::OPEN->value,
            ]);

            // إرسال رسالة ترحيب تلقائية
            $this->sendMessage(
                $conversation,
                'مرحباً! كيف يمكنني مساعدتك؟',
                'system',
                null,
                MessageType::SYSTEM_NOTIFICATION->value
            );

            return $conversation;
        });
    }

    /**
     * إرسال رسالة جديدة.
     */
    public function sendMessage(
        Conversation $conversation,
        string $content,
        string $senderType,
        ?int $senderId,
        string $type = 'text',
        array $attachments = []
    ): Message {
        // التحقق من عدم حظر المحادثة
        $this->ensureNotBlocked($conversation, $senderType);

        // فلترة المحتوى (إزالة أرقام الهواتف والروابط الخارجية)
        $filteredContent = $this->filterMessageContent($content);

        return DB::transaction(function () use (
            $conversation,
            $filteredContent,
            $senderType,
            $senderId,
            $type,
            $attachments
        ) {
            $message = $conversation->messages()->create([
                'sender_type' => $senderType,
                'sender_id' => $senderId,
                'type' => $type,
                'content' => $filteredContent,
                'attachments' => $attachments ?: null,
                'status' => 'sent',
            ]);

            // تحديث المحادثة
        $conversation->update([
    'last_message' => Str::limit($filteredContent, 100),
    'last_message_at' => now(),
    'last_message_by' => $senderType === 'system' ? null : $senderType,
    'status' => ConversationStatus::OPEN->value,
]);

            // زيادة عداد غير المقروء للطرف الآخر
            $this->incrementUnreadCount($conversation, $senderType);

            // إرسال إشعار للطرف الآخر
            $this->notifyRecipient($conversation, $senderType, $filteredContent);

            return $message;
        });
    }

    /**
     * وضع علامة "مقروءة" على رسائل المحادثة.
     */
    public function markAsRead(Conversation $conversation, string $readerType): void
    {
        $readerColumn = $readerType === 'customer' ? 'unread_count_customer' : 'unread_count_branch';

        $conversation->update([$readerColumn => 0]);

        $conversation->messages()
            ->where('sender_type', '!=', $readerType)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'status' => 'read']);
    }

    /**
     * أرشفة محادثة.
     */
    public function archive(Conversation $conversation): void
    {
        $conversation->update(['status' => ConversationStatus::ARCHIVED->value]);
    }

    /**
     * إغلاق محادثة.
     */
    public function close(Conversation $conversation): void
    {
        $conversation->update(['status' => ConversationStatus::CLOSED->value]);
    }

    /**
     * حظر محادثة من قبل طرف.
     */
    public function block(Conversation $conversation, string $blockerType): void
    {
        if ($blockerType === 'customer') {
            $conversation->update(['is_blocked_by_customer' => true]);
        } else {
            $conversation->update(['is_blocked_by_branch' => true]);
        }
    }

    /**
     * جلب محادثات العميل.
     */
  public function getCustomerConversations(Customer $customer): Collection
{
    return Conversation::with(['branch.user', 'branch.store'])
        ->where('customer_id', $customer->id)
        ->orderByDesc('last_message_at')
        ->get();
}

public function getBranchConversations(Branch $branch): Collection
{
    return Conversation::with(['customer.user'])
        ->where('branch_id', $branch->id)
        ->orderByDesc('last_message_at')
        ->get();
}

    /**
     * التحقق من عدم حظر المحادثة.
     */
    protected function ensureNotBlocked(Conversation $conversation, string $senderType): void
    {
        if (
            ($senderType === 'customer' && $conversation->is_blocked_by_branch) ||
            ($senderType === 'branch' && $conversation->is_blocked_by_customer)
        ) {
            throw new \Exception('لا يمكنك إرسال رسالة في هذه المحادثة');
        }
    }

    /**
     * زيادة عداد غير المقروء.
     */
    protected function incrementUnreadCount(Conversation $conversation, string $senderType): void
    {
        if ($senderType === 'customer') {
            $conversation->increment('unread_count_branch');
        } else {
            $conversation->increment('unread_count_customer');
        }
    }

    /**
     * إرسال إشعار للطرف الآخر.
     */
    protected function notifyRecipient(Conversation $conversation, string $senderType, string $content): void
    {
        $recipientUserId = $senderType === 'customer'
            ? $conversation->branch->user_id
            : $conversation->customer->user_id;

        $recipient = \App\Models\User::find($recipientUserId);

        if ($recipient) {
            $this->notificationService->send(
                $recipient,
                'new_message',
                'رسالة جديدة 💬',
                $content,
                ['conversation_id' => $conversation->id],
                route('chat.show', $conversation)
            );
        }
    }

    /**
     * فلترة محتوى الرسالة.
     */
    protected function filterMessageContent(string $content): string
    {
        // إزالة أرقام الهواتف (بسيطة)
        $content = preg_replace('/\b\d{9,15}\b/', '[رقم محذوف]', $content);

        // إزالة الروابط الخارجية
        $content = preg_replace('/https?:\/\/[^\s]+/', '[رابط محذوف]', $content);

        return $content;
    }
}