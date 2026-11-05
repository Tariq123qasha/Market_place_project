<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(protected TicketService $ticketService) {}

    /**
     * عرض جميع تذاكر المستخدم.
     */
    public function index(Request $request): View
    {
        $tickets = SupportTicket::where('user_id', auth()->id())
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->where('subject', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return view('tickets.index', compact('tickets'));
    }

    /**
     * عرض نموذج إنشاء تذكرة.
     */
    public function create(Request $request): View
    {
        $orderId = $request->get('order_id');
        $productId = $request->get('product_id');

        return view('tickets.create', compact('orderId', 'productId'));
    }

    /**
     * حفظ تذكرة جديدة.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:complaint,inquiry,technical_issue,suggestion,refund_request,other',
            'department' => 'required|in:orders,payments,shipping,products,technical,general',
            'priority' => 'nullable|in:low,medium,high',
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'order_id' => 'nullable|exists:orders,id',
            'product_id' => 'nullable|exists:products,id',
            'attachments.*' => 'nullable|file|max:10240',
        ], [
            'subject.required' => 'العنوان مطلوب',
            'description.required' => 'الوصف مطلوب',
        ]);

        try {
            $ticket = $this->ticketService->create($validated, auth()->user());

            return redirect()->route('tickets.show', $ticket)
                ->with('success', 'تم إنشاء تذكرتك بنجاح');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض تفاصيل تذكرة.
     */
    public function show(SupportTicket $ticket): View
    {
        $this->authorizeTicket($ticket);

        $ticket->load(['replies.user', 'activities.user', 'order', 'product', 'assignedAgent']);

        return view('tickets.show', compact('ticket'));
    }

    /**
     * إضافة رد على تذكرة.
     */
    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $request->validate([
            'content' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('tickets', 'public');
                $attachments[] = asset('storage/' . $path);
            }
        }

        try {
            $this->ticketService->reply($ticket, $request->content, auth()->user(), $attachments);

            return back()->with('success', 'تم إرسال ردك');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * إغلاق تذكرة (من المستخدم).
     */
    public function close(SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $this->ticketService->changeStatus($ticket, 'closed', auth()->user(), 'إغلاق من المستخدم');

        return back()->with('success', 'تم إغلاق التذكرة');
    }

    /**
     * إعادة فتح تذكرة.
     */
    public function reopen(SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        if ($ticket->closed_at && $ticket->closed_at->diffInDays(now()) > 7) {
            return back()->with('error', 'انتهت مهلة إعادة الفتح (7 أيام)');
        }

        $this->ticketService->changeStatus($ticket, 'open', auth()->user(), 'إعادة فتح التذكرة');

        return back()->with('success', 'تم إعادة فتح التذكرة');
    }

    /**
     * تقييم خدمة الدعم.
     */
    public function rate(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        $this->ticketService->rate($ticket, $request->rating, $request->comment);

        return back()->with('success', 'شكراً لتقييمك');
    }

    /**
     * تحقق مخصص: يسمح لصاحب التذكرة أو المشرف أو وكيل الدعم.
     */
    private function authorizeTicket(SupportTicket $ticket): void
    {
        $user = auth()->user();

        $isOwner = $ticket->user_id === $user->id;
        $isAdmin = $user->isAdmin();
        $isSupport = $user->isSupportAgent();

        if (!$isOwner && !$isAdmin && !$isSupport) {
            abort(403, 'غير مصرح لك بالوصول لهذه التذكرة');
        }
    }
}