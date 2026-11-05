<?php

namespace App\Services;

use App\Models\TicketTemplate;
use App\Models\User;

class TicketTemplateService
{
    /**
     * إنشاء قالب جديد.
     */
    public function create(array $data, User $user): TicketTemplate
    {
        return TicketTemplate::create([
            'name' => $data['name'],
            'content' => $data['content'],
            'department' => $data['department'] ?? null,
            'created_by' => $user->id,
        ]);
    }

    /**
     * تحديث قالب.
     */
    public function update(TicketTemplate $template, array $data): void
    {
        $template->update($data);
    }

    /**
     * جلب القوالب النشطة حسب القسم.
     */
    public function getActiveByDepartment(?string $department = null)
    {
        return TicketTemplate::where('is_active', true)
            ->when($department, fn($q) => $q->where('department', $department))
            ->get();
    }

    /**
     * زيادة عداد الاستخدام.
     */
    public function incrementUse(TicketTemplate $template): void
    {
        $template->increment('use_count');
    }
}