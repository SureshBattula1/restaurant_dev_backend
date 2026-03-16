<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin Role
        $superAdmin = Role::firstOrCreate(
            ['slug' => 'super-admin'],
            [
                'name' => 'Super Admin',
                'slug' => 'super-admin',
                'description' => 'Full system access',
            ]
        );
        $superAdmin->permissions()->syncWithoutDetaching(Permission::pluck('id'));

        // Admin Role
        $admin = Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Administrative access',
            ]
        );
        $admin->permissions()->syncWithoutDetaching(Permission::whereIn('slug', [
            'pos.view', 'pos.sale.create', 'pos.sale.edit', 'pos.sale.delete', 'pos.sale.complete', 'pos.sale.cancel', 'pos.sale.refund', 'pos.sale.suspend', 'pos.sale.resume', 'pos.payment.process', 'pos.reports.view',
            'kitchen.orders.view', 'kitchen.orders.update', 'kitchen.orders.delete', 'kitchen.manage',
            'inventory.view', 'inventory.item.create', 'inventory.item.edit', 'inventory.item.delete', 'inventory.menu-item.view', 'inventory.menu-item.create', 'inventory.menu-item.edit', 'inventory.menu-item.delete', 'inventory.stock.in', 'inventory.stock.out', 'inventory.stock.adjust', 'inventory.stock.transfer', 'inventory.stock.revert',
            'purchase.view', 'purchase.order.create', 'purchase.order.edit', 'purchase.order.delete', 'purchase.order.confirm', 'purchase.order.cancel', 'purchase.order.revert', 'purchase.receive', 'purchase.suppliers.manage', 'purchase.supplier.view', 'purchase.supplier.create', 'purchase.supplier.edit', 'purchase.supplier.delete', 'purchase.receiving.view', 'purchase.receiving.create',
            'reports.sales.view', 'reports.inventory.view', 'reports.financial.view',
            'admin.users.manage', 'admin.roles.manage', 'admin.locations.manage', 'admin.settings.manage', 'admin.permission.view', 'admin.permission.manage', 'admin.all_branches.view',
            'expense.view', 'expense.create', 'expense.edit', 'expense.delete', 'expense-category.view', 'expense-category.create', 'expense-category.edit', 'expense-category.delete',
            'attendance.view', 'attendance.create', 'attendance.edit', 'attendance.delete', 'attendance.checkin',
            'salary.view', 'salary.calculate', 'salary.pay', 'salary.reports.view',
            'advance-payment.view', 'advance-payment.create', 'advance-payment.edit', 'advance-payment.delete',
            'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.delete', 'financial.dashboard.view', 'cash-register.view', 'cash-register.open', 'cash-register.close',
            'customer.view', 'customer.create', 'customer.edit', 'customer.delete',
            'category.view', 'category.create', 'category.edit', 'category.delete',
        ])->pluck('id'));

        // Manager Role
        $manager = Role::firstOrCreate(
            ['slug' => 'manager'],
            [
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Management access',
            ]
        );
        $manager->permissions()->syncWithoutDetaching(Permission::whereIn('slug', [
            'pos.view', 'pos.sale.create', 'pos.sale.edit', 'pos.sale.complete', 'pos.sale.cancel', 'pos.sale.refund', 'pos.sale.suspend', 'pos.sale.resume', 'pos.payment.process', 'pos.reports.view',
            'kitchen.orders.view', 'kitchen.orders.update', 'kitchen.orders.delete',
            'inventory.view', 'inventory.item.create', 'inventory.item.edit', 'inventory.item.delete', 'inventory.menu-item.view', 'inventory.menu-item.create', 'inventory.menu-item.edit', 'inventory.menu-item.delete', 'inventory.stock.in', 'inventory.stock.out', 'inventory.stock.transfer', 'inventory.stock.revert',
            'purchase.view', 'purchase.order.create', 'purchase.order.edit', 'purchase.order.confirm', 'purchase.order.cancel', 'purchase.order.revert', 'purchase.receive', 'purchase.supplier.view', 'purchase.supplier.create', 'purchase.supplier.edit', 'purchase.receiving.view', 'purchase.receiving.create',
            'reports.sales.view', 'reports.inventory.view', 'reports.financial.view',
            'expense.view', 'expense.create', 'expense.edit', 'expense.delete', 'expense-category.view', 'expense-category.create', 'expense-category.edit', 'expense-category.delete',
            'attendance.view', 'attendance.create', 'attendance.edit', 'attendance.delete', 'attendance.checkin',
            'salary.view', 'salary.calculate', 'salary.pay', 'salary.reports.view',
            'advance-payment.view', 'advance-payment.create', 'advance-payment.edit', 'advance-payment.delete',
            'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.delete', 'financial.dashboard.view', 'cash-register.view', 'cash-register.open', 'cash-register.close',
            'customer.view', 'customer.create', 'customer.edit', 'customer.delete',
            'category.view', 'category.create', 'category.edit', 'category.delete',
        ])->pluck('id'));

        // Cashier Role
        $cashier = Role::firstOrCreate(
            ['slug' => 'cashier'],
            [
                'name' => 'Cashier',
                'slug' => 'cashier',
                'description' => 'POS and payment processing',
            ]
        );
        $cashier->permissions()->syncWithoutDetaching(Permission::whereIn('slug', [
            'pos.view', 'pos.sale.create', 'pos.sale.edit', 'pos.sale.delete', 'pos.sale.complete', 'pos.sale.cancel', 'pos.sale.refund', 'pos.sale.suspend', 'pos.sale.resume', 'pos.payment.process',
        ])->pluck('id'));

        // Kitchen Staff Role
        $kitchenStaff = Role::firstOrCreate(
            ['slug' => 'kitchen-staff'],
            [
                'name' => 'Kitchen Staff',
                'slug' => 'kitchen-staff',
                'description' => 'Kitchen order management',
            ]
        );
        $kitchenStaff->permissions()->syncWithoutDetaching(Permission::whereIn('slug', [
            'kitchen.orders.view', 'kitchen.orders.update', 'kitchen.orders.delete', 'kitchen.manage',
        ])->pluck('id'));

        // Inventory Staff Role
        $inventoryStaff = Role::firstOrCreate(
            ['slug' => 'inventory-staff'],
            [
                'name' => 'Inventory Staff',
                'slug' => 'inventory-staff',
                'description' => 'Inventory management',
            ]
        );
        $inventoryStaff->permissions()->syncWithoutDetaching(Permission::whereIn('slug', [
            'inventory.view', 'inventory.item.create', 'inventory.item.edit', 'inventory.item.delete', 'inventory.menu-item.view', 'inventory.menu-item.create', 'inventory.menu-item.edit', 'inventory.menu-item.delete', 'inventory.stock.in', 'inventory.stock.out', 'inventory.stock.adjust', 'inventory.stock.transfer', 'inventory.stock.revert',
            'purchase.view', 'purchase.receive', 'purchase.supplier.view', 'purchase.supplier.create', 'purchase.supplier.edit', 'purchase.receiving.view', 'purchase.receiving.create',
            'category.view', 'category.create', 'category.edit', 'category.delete',
        ])->pluck('id'));
    }
}

