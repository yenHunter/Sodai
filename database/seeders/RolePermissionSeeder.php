<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]
            ->forgetCachedPermissions();

        // ═══════════════════════════════════════════
        // DEFINE ALL PERMISSIONS
        // ═══════════════════════════════════════════

        $permissions = [

            // Dashboard
            'dashboard.view',

            // Categories
            'category.view',
            'category.create',
            'category.edit',
            'category.delete',

            // Brands
            'brand.view',
            'brand.create',
            'brand.edit',
            'brand.delete',

            // Products
            'product.view',
            'product.create',
            'product.edit',
            'product.delete',

            // Orders
            'order.view',
            'order.create',
            'order.edit',
            'order.update-status',
            'order.cancel',
            'order.delete',

            // Customers
            'customer.view',
            'customer.create',
            'customer.edit',
            'customer.ban',
            'customer.delete',

            // Carts
            'cart.view',
            'cart.delete',

            // Refunds
            'refund.view',
            'refund.create',
            'refund.edit',
            'refund.approve',
            'refund.delete',

            // Attributes
            'attribute.view',
            'attribute.edit',

            // Coupons
            'coupon.view',
            'coupon.create',
            'coupon.edit',
            'coupon.delete',

            // Banners
            'banner.view',
            'banner.create',
            'banner.edit',
            'banner.delete',

            // Offers
            'offer.view',
            'offer.create',
            'offer.edit',
            'offer.delete',

            // FAQs
            'faq.view',
            'faq.create',
            'faq.edit',
            'faq.delete',

            // Reviews
            'review.view',
            'review.approve',
            'review.delete',

            // Reports
            'report.view',

            // Settings
            'setting.view',
            'setting.edit',

            // Admin Management
            'admin.view',
            'admin.create',
            'admin.edit',
            'admin.delete',

            // Role Management
            'role.view',
            'role.create',
            'role.edit',
            'role.delete',

            // System (queue, failed jobs, logs — operational tools, not shop data)
            'system.view',

            // CMS Management
            'cms.view',
            'cms.edit',
        ];

        // Create all permissions for admin guard
        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'admin',
            ]);
        }

        // ═══════════════════════════════════════════
        // CREATE ROLES & ASSIGN PERMISSIONS
        // ═══════════════════════════════════════════

        // ── Super Admin: All permissions ────────────
        $superAdmin = Role::firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'admin',
        ]);
        $superAdmin->givePermissionTo(Permission::where('guard_name', 'admin')->get());

        // ── Manager: Everything except admin management ──
        $manager = Role::firstOrCreate([
            'name' => 'manager',
            'guard_name' => 'admin',
        ]);
        $manager->givePermissionTo([
            'dashboard.view',

            'category.view',
            'category.create',
            'category.edit',
            'category.delete',

            'brand.view',
            'brand.create',
            'brand.edit',
            'brand.delete',

            'product.view',
            'product.create',
            'product.edit',
            'product.delete',

            'order.view',
            'order.create',
            'order.edit',
            'order.update-status',
            'order.cancel',
            'order.delete',

            'customer.view',
            'customer.create',
            'customer.edit',
            'customer.ban',

            'cart.view',
            'cart.delete',

            'refund.view',
            'refund.create',
            'refund.edit',
            'refund.approve',
            'refund.delete',

            'attribute.view',
            'attribute.edit',

            'coupon.view',
            'coupon.create',
            'coupon.edit',
            'coupon.delete',

            'banner.view',
            'banner.create',
            'banner.edit',
            'banner.delete',

            'offer.view',
            'offer.create',
            'offer.edit',
            'offer.delete',

            'faq.view',
            'faq.create',
            'faq.edit',
            'faq.delete',

            'cms.view',
            'cms.edit',

            'review.view',
            'review.approve',
            'review.delete',

            'report.view',
            'setting.view',
        ]);

        // ── Order Manager: Orders & customers only ──
        $orderManager = Role::firstOrCreate([
            'name' => 'order-manager',
            'guard_name' => 'admin',
        ]);
        $orderManager->givePermissionTo([
            'dashboard.view',

            'order.view',
            'order.create',
            'order.edit',
            'order.update-status',
            'order.cancel',

            'customer.view',
        ]);

        // ── Content Editor: Products, Categories, Banners ──
        $contentEditor = Role::firstOrCreate([
            'name' => 'content-editor',
            'guard_name' => 'admin',
        ]);
        $contentEditor->givePermissionTo([
            'dashboard.view',

            'category.view',
            'category.create',
            'category.edit',

            'brand.view',
            'brand.create',
            'brand.edit',

            'product.view',
            'product.create',
            'product.edit',

            'banner.view',
            'banner.create',
            'banner.edit',

            'offer.view',
            'offer.create',
            'offer.edit',

            'faq.view',
            'faq.create',
            'faq.edit',

            'cms.view',
            'cms.edit',
        ]);

        // ── Support: View orders, handle reviews & customers ──
        $support = Role::firstOrCreate([
            'name' => 'support',
            'guard_name' => 'admin',
        ]);
        $support->givePermissionTo([
            'dashboard.view',

            'order.view',

            'customer.view',

            'review.view',
            'review.approve',
        ]);
    }
}
