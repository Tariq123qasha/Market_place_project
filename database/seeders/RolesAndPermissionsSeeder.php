<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ═══════════════════════════════════════════════════════════
        // الصلاحيات (Idempotent)
        // ═══════════════════════════════════════════════════════════
        $permissions = [
            // Products
            'products.view', 'products.create', 'products.edit', 'products.delete', 'products.approve',
            // Categories
            'categories.view', 'categories.create', 'categories.edit', 'categories.delete',
            // Brands
            'brands.view', 'brands.create', 'brands.edit', 'brands.delete',
            // Attributes
            'attributes.view', 'attributes.create', 'attributes.edit', 'attributes.delete',
            // Orders
            'orders.view', 'orders.create', 'orders.edit', 'orders.cancel', 'orders.refund',
            // Customers
            'customers.view', 'customers.edit', 'customers.delete', 'customers.suspend',
            // Branches
            'branches.view', 'branches.create', 'branches.edit', 'branches.delete',
            'branches.approve', 'branches.suspend',
            // Reviews
            'reviews.view', 'reviews.create', 'reviews.edit', 'reviews.delete', 'reviews.approve',
            // Tickets
            'tickets.view', 'tickets.create', 'tickets.edit', 'tickets.assign', 'tickets.close',
            // Settings
            'settings.view', 'settings.edit',
            // Roles
            'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
            // Reports
            'reports.view', 'reports.export',
            // Pages / CMS
            'pages.view', 'pages.create', 'pages.edit', 'pages.delete',
            'blog.view', 'blog.create', 'blog.edit', 'blog.delete',
            'faq.view', 'faq.create', 'faq.edit', 'faq.delete',
            // Inventory
            'inventory.view', 'inventory.create', 'inventory.edit',
            // Warehouses
            'warehouses.view', 'warehouses.create', 'warehouses.edit', 'warehouses.delete',
            // Shipping
            'shipping.view', 'shipping.edit',
            // Promotions
            'promotions.view', 'promotions.create', 'promotions.edit', 'promotions.delete',
            // Banners
            'banners.view', 'banners.create', 'banners.edit', 'banners.delete',
            // Returns
            'returns.view', 'returns.approve', 'returns.reject', 'returns.inspect',
            // Wallets
            'wallets.view', 'wallets.credit', 'wallets.debit', 'wallets.freeze',
            // Withdrawals & Deposits
            'withdrawals.view', 'withdrawals.review',
            'deposits.view', 'deposits.review',
            // Commissions
            'commissions.view', 'commissions.create', 'commissions.edit', 'commissions.delete',
            // Subscriptions
            'subscriptions.view', 'subscriptions.create', 'subscriptions.edit', 'subscriptions.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        // ═══════════════════════════════════════════════════════════
        // Roles (Idempotent)
        // ═══════════════════════════════════════════════════════════
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all());

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(
            Permission::where('name', '!=', 'roles.delete')->get()
        );

        $branch = Role::firstOrCreate(['name' => 'branch', 'guard_name' => 'web']);
        $branch->syncPermissions([
            'products.view', 'products.create', 'products.edit', 'products.delete',
            'orders.view', 'orders.edit', 'orders.cancel',
            'reviews.view', 'tickets.view', 'tickets.create',
            'reports.view', 'reports.export',
            'inventory.view', 'inventory.create', 'inventory.edit',
            'warehouses.view', 'warehouses.create', 'warehouses.edit', 'warehouses.delete',
            'shipping.view', 'shipping.edit',
            'promotions.view', 'promotions.create', 'promotions.edit', 'promotions.delete',
            'banners.view', 'banners.create', 'banners.edit', 'banners.delete',
            'returns.view', 'returns.approve', 'returns.reject', 'returns.inspect',
            'wallets.view', 'withdrawals.view',
            'commissions.view', 'subscriptions.view',
        ]);

        $customer = Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        $customer->syncPermissions([
            'orders.view', 'orders.create', 'orders.cancel',
            'reviews.view', 'reviews.create', 'reviews.edit',
            'tickets.view', 'tickets.create',
        ]);

        $support = Role::firstOrCreate(['name' => 'support', 'guard_name' => 'web']);
        $support->syncPermissions([
            'customers.view', 'branches.view', 'orders.view',
            'reviews.view', 'reviews.approve',
            'tickets.view', 'tickets.create', 'tickets.edit', 'tickets.assign', 'tickets.close',
            'returns.view',
        ]);

        $deliveryAgent = Role::firstOrCreate(['name' => 'delivery_agent', 'guard_name' => 'web']);

        $this->command->info('✅ Roles & Permissions: ' . Permission::count() . ' permissions, ' . Role::count() . ' roles');
    }
}