<?php

namespace Database\Seeders\Delivery;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DeliveryPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // ═══ Agent Permissions ═══
            'agent.dashboard.view',
            'agent.profile.edit',
            'agent.profile.upload-documents',
            'agent.tasks.view',
            'agent.tasks.accept',
            'agent.tasks.reject',
            'agent.tasks.self-assign',
            'agent.tasks.update-status',
            'agent.tasks.pod',
            'agent.tasks.rto',
            'agent.shifts.view',
            'agent.shifts.check-in',
            'agent.shifts.check-out',
            'agent.wallet.view',
            'agent.wallet.withdraw',
            'agent.performance.view',
            'agent.incidents.report',
            'agent.support.create',

            // ═══ Admin Permissions ═══
            'admin.delivery-agents.view',
            'admin.delivery-agents.create',
            'admin.delivery-agents.edit',
            'admin.delivery-agents.delete',
            'admin.delivery-agents.verify-kyc',
            'admin.delivery-agents.suspend',
            'admin.delivery-tasks.view',
            'admin.delivery-tasks.assign',
            'admin.delivery-tasks.reassign',
            'admin.delivery-tasks.cancel',
            'admin.delivery-rto.view',
            'admin.delivery-rto.review',
            'admin.delivery-reports.view',
        ];

        // Create all permissions (idempotent)
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        // ═══ Assign to delivery_agent role ═══
        $agentRole = Role::firstOrCreate(
            ['name' => 'delivery_agent', 'guard_name' => 'web']
        );

        $agentPermissions = array_filter(
            $permissions,
            fn (string $p) => str_starts_with($p, 'agent.')
        );

        $agentRole->syncPermissions($agentPermissions);

        // ═══ Assign to admin role ═══
        $adminRole = Role::firstOrCreate(
            ['name' => 'admin', 'guard_name' => 'web']
        );

        $adminPermissions = array_filter(
            $permissions,
            fn (string $p) => str_starts_with($p, 'admin.')
        );

        $adminRole->givePermissionTo($adminPermissions);

        // ═══ Assign all to super_admin role ═══
        $superAdmin = Role::firstOrCreate(
            ['name' => 'super_admin', 'guard_name' => 'web']
        );

        $superAdmin->syncPermissions(Permission::all());

        $this->command->info('✅ Delivery permissions: ' . count($permissions));
        $this->command->info('   → Agent role: ' . count($agentPermissions) . ' permissions');
        $this->command->info('   → Admin role: ' . count($adminPermissions) . ' permissions');
    }
}