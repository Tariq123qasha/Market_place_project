<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\SupportAgent;
use App\Models\SupportDepartment;
use App\Models\SupportTicket;
use App\Models\TicketActivityLog;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SupportTicketSeeder extends Seeder
{
    public function run(): void
    {
        $customers = Customer::take(10)->get();

        if ($customers->isEmpty()) {
            $this->command->warn('⏭️ No customers. Run DemoDataSeeder first.');
            return;
        }

        // Find a support user (support role or super_admin)
        $supportAgent = SupportAgent::where('is_active', true)->first();
        $supportUserId = $supportAgent?->user_id
            ?? User::whereIn('user_type', ['support', 'super_admin'])->value('id');

        if (!$supportUserId) {
            $this->command->error('❌ No support user. Run DemoDataSeeder first.');
            return;
        }
// ✅ فلترة صارمة: فقط قيم enum الصالحة
$validDepartments = ['orders', 'payments', 'shipping', 'products', 'technical', 'general'];

$departments = SupportDepartment::whereIn('code', $validDepartments)
    ->pluck('code')
    ->toArray();

// Fallback
if (empty($departments)) {
    $departments = $validDepartments;
}
        if (empty($departments)) {
            $this->command->error('❌ No departments. Run SupportDepartmentsSeeder first.');
            return;
        }

        $created = 0;

        foreach ($customers as $idx => $customer) {
            if (SupportTicket::where('user_id', $customer->user_id)->exists()) {
                continue;
            }

            try {
                DB::transaction(function () use ($customer, $idx, $supportUserId, $departments, &$created) {
                    $this->createTicket($customer, $idx, $supportUserId, $departments);
                    $created++;
                });
            } catch (\Throwable $e) {
                $this->command->error("  ❌ Customer #{$customer->id}: {$e->getMessage()}");
            }
        }

        $this->reportSummary($created);
    }

    private function createTicket(
        Customer $customer,
        int $idx,
        int $supportUserId,
        array $departments
    ): void {
        $user = $customer->user;
        if (!$user) return;

        $templates = [
            ['type' => 'complaint',       'subject' => 'المنتج وصل بحالة سيئة',    'description' => 'المنتج به كسر في الغلاف الخارجي.'],
            ['type' => 'inquiry',         'subject' => 'استفسار عن موعد التوصيل',  'description' => 'طلبت منتجاً قبل 3 أيام ولم يصل بعد.'],
            ['type' => 'technical_issue', 'subject' => 'مشكلة في تسجيل الدخول',    'description' => 'لا أستطيع تسجيل الدخول إلى حسابي.'],
            ['type' => 'refund_request',  'subject' => 'طلب استرداد مبلغ',         'description' => 'أرغب في استرداد المبلغ المدفوع.'],
            ['type' => 'complaint',       'subject' => 'تأخر شديد في الطلب',       'description' => 'طلبي متأخر عن الموعد المحدد بـ 5 أيام.'],
            ['type' => 'inquiry',         'subject' => 'كيف ألغي طلبي؟',           'description' => 'أريد إلغاء طلب تم إنشاؤه قبل ساعة.'],
            ['type' => 'technical_issue', 'subject' => 'مشكلة في الدفع',           'description' => 'عند محاولة الدفع تظهر رسالة خطأ.'],
            ['type' => 'inquiry',         'subject' => 'هل يوجد شحن دولي؟',        'description' => 'أرغب في الشراء من خارج السعودية.'],
            ['type' => 'complaint',       'subject' => 'منتج مختلف عن الوصف',      'description' => 'المنتج الذي وصلني مختلف عن الصور.'],
            ['type' => 'inquiry',         'subject' => 'سياسة الاسترجاع',          'description' => 'ما هي مدة الاسترجاع؟'],
        ];

        $template = $templates[$idx % count($templates)];
        $department = $departments[$idx % count($departments)] ?? 'general';

        // Status distribution
        $statuses = ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'];
        $status = $statuses[$idx % count($statuses)];

        // Priority distribution
        $priorities = ['low', 'medium', 'medium', 'high', 'urgent'];
        $priority = $priorities[$idx % count($priorities)];

        $createdAt = now()->subDays(rand(1, 15))->subHours(rand(0, 23));

        // Ticket number
   // ✅ استخدام max(id) لضمان رقم فريد حتى عند الحذف
$nextNumber = (SupportTicket::whereYear('created_at', date('Y'))->max('id') ?? 0) + 1;

// أو الأفضل: استخدام count() + رقم عشوائي
$ticketNumber = 'TKT-' . date('Y') . '-' . str_pad(
    $nextNumber,
    4, '0', STR_PAD_LEFT
);

        $isAssigned = in_array($status, ['in_progress', 'waiting_customer', 'resolved', 'closed']);

        // ═══════════════════════════════════════════════════════════
        // Create ticket
        // ═══════════════════════════════════════════════════════════
      // تحقق من عدم وجود التذكرة مسبقاً
if (SupportTicket::where('ticket_number', $ticketNumber)->exists()) {
    $ticketNumber = 'TKT-' . date('Y') . '-' . rand(10000, 99999);
}
        $ticket = SupportTicket::create([
            'ticket_number'     => $ticketNumber,
            'user_id'           => $user->id,
            'user_type'         => 'customer',
            'type'              => $template['type'],
            'department'        => $department,
            'priority'          => $priority,
            'subject'           => $template['subject'],
            'description'       => $template['description'],
            'order_id'          => null,
            'sub_order_id'      => null,
            'product_id'        => null,
            'status'            => $status,
            'assigned_to'       => $isAssigned ? $supportUserId : null,
            'assigned_at'       => $isAssigned ? $createdAt->copy()->addMinutes(30) : null,
            'first_response_at' => $isAssigned ? $createdAt->copy()->addHours(2) : null,
            'resolved_at'       => $status === 'resolved' ? $createdAt->copy()->addHours(6) : null,
            'closed_at'         => $status === 'closed'   ? $createdAt->copy()->addHours(24) : null,
            'created_at'        => $createdAt,
            'updated_at'        => $createdAt->copy()->addHours(rand(1, 12)),
        ]);

        // ═══════════════════════════════════════════════════════════
        // Auto-reply (support, NOT system!)
        // ═══════════════════════════════════════════════════════════
        TicketReply::create([
            'ticket_id'        => $ticket->id,
            'user_id'          => $supportUserId,
            'user_type'        => 'support',        // ✅ ENUM valid value
            'content'          => "تم استلام تذكرتك رقم #{$ticketNumber}. سنراجعها ونرد عليك خلال 24 ساعة.",
            'attachments'      => null,
            'is_internal_note' => false,
            'created_at'       => $createdAt->copy()->addSeconds(5),
            'updated_at'       => $createdAt->copy()->addSeconds(5),
        ]);

        // Additional reply if assigned
        if ($isAssigned) {
            TicketReply::create([
                'ticket_id'        => $ticket->id,
                'user_id'          => $supportUserId,
                'user_type'        => 'support',     // ✅
                'content'          => "مرحباً {$user->first_name}، شكراً لتواصلك. سنرد قريباً.",
                'attachments'      => null,
                'is_internal_note' => false,
                'created_at'       => $createdAt->copy()->addHours(2),
                'updated_at'       => $createdAt->copy()->addHours(2),
            ]);
        }

        // ═══════════════════════════════════════════════════════════
        // Activity logs
        // ═══════════════════════════════════════════════════════════
        TicketActivityLog::create([
            'ticket_id'  => $ticket->id,
            'user_id'    => $user->id,
            'action'     => 'created',
            'old_value'  => null,
            'new_value'  => 'open',
            'details'    => 'تم إنشاء التذكرة',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        if ($isAssigned) {
            TicketActivityLog::create([
                'ticket_id'  => $ticket->id,
                'user_id'    => $supportUserId,
                'action'     => 'assigned',
                'old_value'  => null,
                'new_value'  => "user:{$supportUserId}",
                'details'    => 'تم تعيين التذكرة للموظف',
                'created_at' => $createdAt->copy()->addMinutes(30),
                'updated_at' => $createdAt->copy()->addMinutes(30),
            ]);
        }

        if (in_array($status, ['resolved', 'closed'], true)) {
            TicketActivityLog::create([
                'ticket_id'  => $ticket->id,
                'user_id'    => $supportUserId,
                'action'     => 'status_changed',
                'old_value'  => 'in_progress',
                'new_value'  => $status,
                'details'    => 'تم تحديث حالة التذكرة',
                'created_at' => $status === 'resolved'
                    ? $createdAt->copy()->addHours(6)
                    : $createdAt->copy()->addHours(24),
                'updated_at' => $status === 'resolved'
                    ? $createdAt->copy()->addHours(6)
                    : $createdAt->copy()->addHours(24),
            ]);
        }
    }

    private function reportSummary(int $created): void
    {
        $this->command->info('');
        $this->command->info("✅ Support tickets: {$created} new, " . SupportTicket::count() . ' total');

        $stats = SupportTicket::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->get()
            ->map(fn($r) => [$r->status, $r->total])->toArray();

        if (!empty($stats)) {
            $this->command->table(['Status', 'Count'], $stats);
        }

        $this->command->info('   Replies: ' . TicketReply::count());
        $this->command->info('   Activity logs: ' . TicketActivityLog::count());
    }
}