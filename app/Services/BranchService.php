<?php

namespace App\Services;

use App\Models\User;
use App\Models\Branch;
use App\Models\Store;
use App\Models\BranchAuditLog;
use App\Enums\UserType;
use App\Enums\UserStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BranchService
{
    /**
     * تسجيل بائع جديد (بعد إنشاء المستخدم)
     */
    public function registerBranch(User $user, array $storeData): Branch
    {
        return DB::transaction(function () use ($user, $storeData) {
            // إنشاء سجل البائع
            $branch = Branch::create([
                'user_id' => $user->id,
                'status' => 'pending',
                'plan' => 'basic',
            ]);

            // إنشاء المتجر المرتبط
            Store::create([
                'branch_id' => $branch->id,
                'name' => $storeData['store_name'],
                'slug' => Str::slug($storeData['store_name']) . '-' . $branch->id,
                'description' => $storeData['store_description'] ?? null,
                'category_id' => $storeData['category_id'] ?? null,
                'status' => 'inactive',
            ]);

            return $branch;
        });
    }

       public function approve(Branch $branch, User $approvedBy): void
    {
        DB::transaction(function () use ($branch, $approvedBy) {
            $oldStatus = $branch->status;
            
            $branch->update([
                'status' => 'active',
                'approved_at' => now(),
                'approved_by' => $approvedBy->id,
            ]);

            // ✅ حماية من الخطأ إذا كان المستخدم غير موجود
            if ($branch->user) {
                $branch->user->update(['status' => UserStatus::ACTIVE->value]);
            }

            // ✅ حماية من الخطأ إذا كان المتجر غير موجود
            if ($branch->store) {
                $branch->store->update(['status' => 'active']);
            }

            BranchAuditLog::log($branch, 'approved', 
                ['status' => $oldStatus], 
                ['status' => 'active'],
                'تمت الموافقة على البائع'
            );
        });
    }

    public function suspend(Branch $branch, string $reason): void
    {
        DB::transaction(function () use ($branch, $reason) {
            $oldStatus = $branch->status;
            
            $branch->update(['status' => 'suspended']);
            
            if ($branch->store) {
                $branch->store->update(['status' => 'suspended']);
            }

            BranchAuditLog::log($branch, 'suspended',
                ['status' => $oldStatus],
                ['status' => 'suspended'],
                $reason
            );
        });
    }

    public function ban(Branch $branch, string $reason): void
    {
        DB::transaction(function () use ($branch, $reason) {
            $oldStatus = $branch->status;
            
            $branch->update(['status' => 'banned']);
            
            if ($branch->store) {
                $branch->store->update(['status' => 'closed']);
            }
            
            if ($branch->user) {
                $branch->user->update(['status' => UserStatus::SUSPENDED->value]);
            }

            BranchAuditLog::log($branch, 'banned',
                ['status' => $oldStatus],
                ['status' => 'banned'],
                $reason
            );
        });
    }

    public function reactivate(Branch $branch): void
    {
        DB::transaction(function () use ($branch) {
            $branch->update(['status' => 'active']);
            
            if ($branch->store) {
                $branch->store->update(['status' => 'active']);
            }
            
            if ($branch->user) {
                $branch->user->update(['status' => UserStatus::ACTIVE->value]);
            }

            BranchAuditLog::log($branch, 'reactivated',
                ['status' => 'suspended'],
                ['status' => 'active']
            );
        });
    }

    /**
     * رفض البائع
     */
    public function reject(Branch $branch, string $reason): void
    {
        $oldStatus = $branch->status;
        
        $branch->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);

        BranchAuditLog::log($branch, 'rejected',
            ['status' => $oldStatus],
            ['status' => 'rejected'],
            $reason
        );
    }


    /**
     * تحديث إعدادات المتجر
     */
    public function updateStore(Branch $branch, array $data): void
    {
        $store = $branch->store;
        
        if (isset($data['name']) && $data['name'] !== $store->name) {
            // التحقق من إمكانية تغيير الاسم (مرة كل 90 يوم)
            if ($store->last_name_change_at && $store->last_name_change_at->diffInDays(now()) < 90) {
                throw new \Exception('لا يمكن تغيير اسم المتجر إلا مرة واحدة كل 90 يوماً');
            }
            $data['last_name_change_at'] = now();
            $data['slug'] = Str::slug($data['name']) . '-' . $branch->id;
        }

        $store->update($data);
    }
}