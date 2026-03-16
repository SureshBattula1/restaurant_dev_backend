<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // POS Permissions
            ['name' => 'View POS', 'slug' => 'pos.view', 'module' => 'POS'],
            ['name' => 'Create Sale', 'slug' => 'pos.sale.create', 'module' => 'POS'],
            ['name' => 'Edit Sale', 'slug' => 'pos.sale.edit', 'module' => 'POS'],
            ['name' => 'Delete Sale', 'slug' => 'pos.sale.delete', 'module' => 'POS'],
            ['name' => 'Complete Sale', 'slug' => 'pos.sale.complete', 'module' => 'POS'],
            ['name' => 'Cancel Sale', 'slug' => 'pos.sale.cancel', 'module' => 'POS'],
            ['name' => 'Refund Sale', 'slug' => 'pos.sale.refund', 'module' => 'POS'],
            ['name' => 'Suspend Sale', 'slug' => 'pos.sale.suspend', 'module' => 'POS'],
            ['name' => 'Resume Sale', 'slug' => 'pos.sale.resume', 'module' => 'POS'],
            ['name' => 'Process Payment', 'slug' => 'pos.payment.process', 'module' => 'POS'],
            ['name' => 'View Reports', 'slug' => 'pos.reports.view', 'module' => 'POS'],

            // Kitchen Permissions
            ['name' => 'View Kitchen Orders', 'slug' => 'kitchen.orders.view', 'module' => 'Kitchen'],
            ['name' => 'Update Order Status', 'slug' => 'kitchen.orders.update', 'module' => 'Kitchen'],
            ['name' => 'Delete Kitchen Order', 'slug' => 'kitchen.orders.delete', 'module' => 'Kitchen'],
            ['name' => 'Manage Kitchen', 'slug' => 'kitchen.manage', 'module' => 'Kitchen'],

            // Inventory Permissions
            ['name' => 'View Inventory', 'slug' => 'inventory.view', 'module' => 'Inventory'],
            ['name' => 'Create Item', 'slug' => 'inventory.item.create', 'module' => 'Inventory'],
            ['name' => 'Edit Item', 'slug' => 'inventory.item.edit', 'module' => 'Inventory'],
            ['name' => 'Delete Item', 'slug' => 'inventory.item.delete', 'module' => 'Inventory'],
            ['name' => 'View Menu Item', 'slug' => 'inventory.menu-item.view', 'module' => 'Inventory'],
            ['name' => 'Create Menu Item', 'slug' => 'inventory.menu-item.create', 'module' => 'Inventory'],
            ['name' => 'Edit Menu Item', 'slug' => 'inventory.menu-item.edit', 'module' => 'Inventory'],
            ['name' => 'Delete Menu Item', 'slug' => 'inventory.menu-item.delete', 'module' => 'Inventory'],
            ['name' => 'Stock In', 'slug' => 'inventory.stock.in', 'module' => 'Inventory'],
            ['name' => 'Stock Out', 'slug' => 'inventory.stock.out', 'module' => 'Inventory'],
            ['name' => 'Stock Adjustment', 'slug' => 'inventory.stock.adjust', 'module' => 'Inventory'],
            ['name' => 'Stock Transfer', 'slug' => 'inventory.stock.transfer', 'module' => 'Inventory'],
            ['name' => 'Stock Revert', 'slug' => 'inventory.stock.revert', 'module' => 'Inventory'],

            // Purchase Permissions
            ['name' => 'View Purchases', 'slug' => 'purchase.view', 'module' => 'Purchase'],
            ['name' => 'Create Purchase Order', 'slug' => 'purchase.order.create', 'module' => 'Purchase'],
            ['name' => 'Edit Purchase Order', 'slug' => 'purchase.order.edit', 'module' => 'Purchase'],
            ['name' => 'Delete Purchase Order', 'slug' => 'purchase.order.delete', 'module' => 'Purchase'],
            ['name' => 'Confirm Purchase Order', 'slug' => 'purchase.order.confirm', 'module' => 'Purchase'],
            ['name' => 'Cancel Purchase Order', 'slug' => 'purchase.order.cancel', 'module' => 'Purchase'],
            ['name' => 'Revert Purchase Order', 'slug' => 'purchase.order.revert', 'module' => 'Purchase'],
            ['name' => 'Receive Goods', 'slug' => 'purchase.receive', 'module' => 'Purchase'],
            ['name' => 'Manage Suppliers', 'slug' => 'purchase.suppliers.manage', 'module' => 'Purchase'],
            ['name' => 'View Supplier', 'slug' => 'purchase.supplier.view', 'module' => 'Purchase'],
            ['name' => 'Create Supplier', 'slug' => 'purchase.supplier.create', 'module' => 'Purchase'],
            ['name' => 'Edit Supplier', 'slug' => 'purchase.supplier.edit', 'module' => 'Purchase'],
            ['name' => 'Delete Supplier', 'slug' => 'purchase.supplier.delete', 'module' => 'Purchase'],
            ['name' => 'View Receiving', 'slug' => 'purchase.receiving.view', 'module' => 'Purchase'],
            ['name' => 'Create Receiving', 'slug' => 'purchase.receiving.create', 'module' => 'Purchase'],

            // Reports Permissions
            ['name' => 'View Sales Reports', 'slug' => 'reports.sales.view', 'module' => 'Reports'],
            ['name' => 'View Inventory Reports', 'slug' => 'reports.inventory.view', 'module' => 'Reports'],
            ['name' => 'View Financial Reports', 'slug' => 'reports.financial.view', 'module' => 'Reports'],

            // Admin Permissions
            ['name' => 'Manage Users', 'slug' => 'admin.users.manage', 'module' => 'Admin'],
            ['name' => 'Manage Roles', 'slug' => 'admin.roles.manage', 'module' => 'Admin'],
            ['name' => 'Manage Locations', 'slug' => 'admin.locations.manage', 'module' => 'Admin'],
            ['name' => 'Manage Settings', 'slug' => 'admin.settings.manage', 'module' => 'Admin'],
            ['name' => 'View Permissions', 'slug' => 'admin.permission.view', 'module' => 'Admin'],
            ['name' => 'Manage Permissions', 'slug' => 'admin.permission.manage', 'module' => 'Admin'],
            ['name' => 'View All Branches', 'slug' => 'admin.all_branches.view', 'module' => 'Admin'],

            // Expense Permissions
            ['name' => 'View Expenses', 'slug' => 'expense.view', 'module' => 'Expense'],
            ['name' => 'Create Expense', 'slug' => 'expense.create', 'module' => 'Expense'],
            ['name' => 'Edit Expense', 'slug' => 'expense.edit', 'module' => 'Expense'],
            ['name' => 'Delete Expense', 'slug' => 'expense.delete', 'module' => 'Expense'],
            ['name' => 'View Expense Category', 'slug' => 'expense-category.view', 'module' => 'Expense'],
            ['name' => 'Create Expense Category', 'slug' => 'expense-category.create', 'module' => 'Expense'],
            ['name' => 'Edit Expense Category', 'slug' => 'expense-category.edit', 'module' => 'Expense'],
            ['name' => 'Delete Expense Category', 'slug' => 'expense-category.delete', 'module' => 'Expense'],

            // Attendance Permissions
            ['name' => 'View Attendance', 'slug' => 'attendance.view', 'module' => 'HR'],
            ['name' => 'Create Attendance', 'slug' => 'attendance.create', 'module' => 'HR'],
            ['name' => 'Edit Attendance', 'slug' => 'attendance.edit', 'module' => 'HR'],
            ['name' => 'Delete Attendance', 'slug' => 'attendance.delete', 'module' => 'HR'],
            ['name' => 'Check In/Out', 'slug' => 'attendance.checkin', 'module' => 'HR'],

            // Salary Permissions
            ['name' => 'View Salaries', 'slug' => 'salary.view', 'module' => 'HR'],
            ['name' => 'Calculate Salary', 'slug' => 'salary.calculate', 'module' => 'HR'],
            ['name' => 'Pay Salary', 'slug' => 'salary.pay', 'module' => 'HR'],
            ['name' => 'View Salary Reports', 'slug' => 'salary.reports.view', 'module' => 'HR'],

            // Advance Payment Permissions
            ['name' => 'View Advance Payment', 'slug' => 'advance-payment.view', 'module' => 'HR'],
            ['name' => 'Create Advance Payment', 'slug' => 'advance-payment.create', 'module' => 'HR'],
            ['name' => 'Edit Advance Payment', 'slug' => 'advance-payment.edit', 'module' => 'HR'],
            ['name' => 'Delete Advance Payment', 'slug' => 'advance-payment.delete', 'module' => 'HR'],

            // Transaction Permissions
            ['name' => 'View Transactions', 'slug' => 'transactions.view', 'module' => 'Finance'],
            ['name' => 'Create Transaction', 'slug' => 'transactions.create', 'module' => 'Finance'],
            ['name' => 'Edit Transaction', 'slug' => 'transactions.edit', 'module' => 'Finance'],
            ['name' => 'Delete Transaction', 'slug' => 'transactions.delete', 'module' => 'Finance'],

            // Financial Dashboard Permissions
            ['name' => 'View Financial Dashboard', 'slug' => 'financial.dashboard.view', 'module' => 'Finance'],

            // Cash Register Permissions
            ['name' => 'View Cash Register', 'slug' => 'cash-register.view', 'module' => 'Finance'],
            ['name' => 'Open Cash Register', 'slug' => 'cash-register.open', 'module' => 'Finance'],
            ['name' => 'Close Cash Register', 'slug' => 'cash-register.close', 'module' => 'Finance'],

            // Customer Permissions
            ['name' => 'View Customer', 'slug' => 'customer.view', 'module' => 'Customer'],
            ['name' => 'Create Customer', 'slug' => 'customer.create', 'module' => 'Customer'],
            ['name' => 'Edit Customer', 'slug' => 'customer.edit', 'module' => 'Customer'],
            ['name' => 'Delete Customer', 'slug' => 'customer.delete', 'module' => 'Customer'],

            // Category (Item Category) Permissions
            ['name' => 'View Category', 'slug' => 'category.view', 'module' => 'Category'],
            ['name' => 'Create Category', 'slug' => 'category.create', 'module' => 'Category'],
            ['name' => 'Edit Category', 'slug' => 'category.edit', 'module' => 'Category'],
            ['name' => 'Delete Category', 'slug' => 'category.delete', 'module' => 'Category'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }
    }
}

