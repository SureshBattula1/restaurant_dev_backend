<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Check if index exists
     */
    private function indexExists($table, $indexName): bool
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            $indexes = DB::select("PRAGMA index_list(" . $table . ")");
            foreach ($indexes as $idx) {
                if (($idx->name ?? '') === $indexName) {
                    return true;
                }
            }
            return false;
        }
        $connection = Schema::getConnection();
        $databaseName = $connection->getDatabaseName();
        $result = DB::select(
            "SELECT COUNT(*) as count FROM information_schema.statistics 
             WHERE table_schema = ? AND table_name = ? AND index_name = ?",
            [$databaseName, $table, $indexName]
        );
        return $result[0]->count > 0;
    }
    /**
     * Run the migrations to add comprehensive indexes for super-fast performance
     */
    public function up(): void
    {
        // Sales table indexes
        Schema::table('sales', function (Blueprint $table) {
            // Composite indexes for common queries
            if (!$this->indexExists('sales', 'idx_sales_location_status_date')) {
                $table->index(['location_id', 'status', 'sale_date'], 'idx_sales_location_status_date');
            }
            if (!$this->indexExists('sales', 'idx_sales_location_date')) {
                $table->index(['location_id', 'sale_date'], 'idx_sales_location_date');
            }
            if (!$this->indexExists('sales', 'idx_sales_status_date')) {
                $table->index(['status', 'sale_date'], 'idx_sales_status_date');
            }
            if (!$this->indexExists('sales', 'idx_sales_customer_date')) {
                $table->index(['customer_id', 'sale_date'], 'idx_sales_customer_date');
            }
            if (!$this->indexExists('sales', 'idx_sales_employee_date')) {
                $table->index(['employee_id', 'sale_date'], 'idx_sales_employee_date');
            }
            if (!$this->indexExists('sales', 'idx_sales_payment_status')) {
                $table->index(['payment_status', 'status'], 'idx_sales_payment_status');
            }
            if (!$this->indexExists('sales', 'sales_created_at_index')) {
                $table->index('created_at'); // For recent sales queries
            }
            if (!$this->indexExists('sales', 'sales_updated_at_index')) {
                $table->index('updated_at'); // For sync operations
            }
        });

        // Sales items table indexes (menu_item_id added in 2026 migration; use item_id if older schema)
        Schema::table('sales_items', function (Blueprint $table) {
            $itemCol = Schema::hasColumn('sales_items', 'menu_item_id') ? 'menu_item_id' : 'item_id';
            if (!$this->indexExists('sales_items', 'idx_sale_items_sale_menu')) {
                $table->index(['sale_id', $itemCol], 'idx_sale_items_sale_menu');
            }
            $colIndex = $itemCol === 'menu_item_id' ? 'sales_items_menu_item_id_index' : 'sales_items_item_id_index';
            if (!$this->indexExists('sales_items', $colIndex)) {
                $table->index($itemCol); // For item sales reports
            }
            if (!$this->indexExists('sales_items', 'sales_items_kitchen_order_id_index')) {
                $table->index('kitchen_order_id'); // For kitchen order lookups
            }
            if (!$this->indexExists('sales_items', 'sales_items_created_at_index')) {
                $table->index('created_at');
            }
        });

        // Menu items table indexes (if exists)
        if (Schema::hasTable('menu_items')) {
            Schema::table('menu_items', function (Blueprint $table) {
                // Only add location_id index if column exists
                if (Schema::hasColumn('menu_items', 'location_id')) {
                    $table->index(['location_id', 'status'], 'idx_menu_items_location_status');
                }
                if (!$this->indexExists('menu_items', 'idx_menu_items_category_status')) {
                    $table->index(['category_id', 'status'], 'idx_menu_items_category_status');
                }
                // Check if indexes don't already exist
                if (!$this->indexExists('menu_items', 'menu_items_barcode_index')) {
                    $table->index('barcode'); // For barcode lookups
                }
                if (!$this->indexExists('menu_items', 'menu_items_sku_index')) {
                    $table->index('sku'); // For SKU lookups
                }
                // Full-text index (MySQL/MariaDB only)
                if (config('database.default') === 'mysql') {
                    try {
                        if (!$this->indexExists('menu_items', 'menu_items_name_description_fulltext')) {
                            $table->fullText(['name', 'description']); // For search
                        }
                    } catch (\Exception $e) {
                        // Skip if full-text not supported or already exists
                    }
                }
            });
        }

        // Items table indexes
        if (Schema::hasTable('items')) {
            Schema::table('items', function (Blueprint $table) {
                if (!$this->indexExists('items', 'idx_items_category_status')) {
                    $table->index(['category_id', 'status'], 'idx_items_category_status');
                }
                // Check if type column exists
                if (Schema::hasColumn('items', 'type') && !$this->indexExists('items', 'idx_items_type_status')) {
                    $table->index(['type', 'status'], 'idx_items_type_status');
                }
                // Full-text index (MySQL/MariaDB only)
                if (config('database.default') === 'mysql') {
                    try {
                        if (!$this->indexExists('items', 'items_name_description_fulltext')) {
                            $table->fullText(['name', 'description']); // For search
                        }
                    } catch (\Exception $e) {
                        // Skip if full-text not supported or already exists
                    }
                }
            });
        }

        // Inventory transactions indexes
        if (Schema::hasTable('inventory_transactions')) {
            Schema::table('inventory_transactions', function (Blueprint $table) {
                if (!$this->indexExists('inventory_transactions', 'idx_inv_trans_item_location_date')) {
                    $table->index(['item_id', 'location_id', 'created_at'], 'idx_inv_trans_item_location_date');
                }
                if (!$this->indexExists('inventory_transactions', 'idx_inv_trans_location_type_date')) {
                    $table->index(['location_id', 'transaction_type', 'created_at'], 'idx_inv_trans_location_type_date');
                }
                if (!$this->indexExists('inventory_transactions', 'idx_inv_trans_reference')) {
                    $table->index(['reference_type', 'reference_id'], 'idx_inv_trans_reference');
                }
                if (!$this->indexExists('inventory_transactions', 'inventory_transactions_created_at_index')) {
                    $table->index('created_at'); // For date range queries
                }
            });
        }

        // Item quantities indexes
        if (Schema::hasTable('item_quantities')) {
            Schema::table('item_quantities', function (Blueprint $table) {
                if (!$this->indexExists('item_quantities', 'idx_item_qty_item_location')) {
                    $table->index(['item_id', 'location_id'], 'idx_item_qty_item_location');
                }
                if (!$this->indexExists('item_quantities', 'idx_item_qty_location_qty')) {
                    $table->index(['location_id', 'quantity'], 'idx_item_qty_location_qty'); // For low stock queries
                }
            });
        }

        // Kitchen orders indexes
        if (Schema::hasTable('kitchen_orders')) {
            Schema::table('kitchen_orders', function (Blueprint $table) {
                if (!$this->indexExists('kitchen_orders', 'idx_kitchen_orders_sale_status')) {
                    $table->index(['sale_id', 'status'], 'idx_kitchen_orders_sale_status');
                }
                if (!$this->indexExists('kitchen_orders', 'idx_kitchen_orders_status_date')) {
                    $table->index(['status', 'created_at'], 'idx_kitchen_orders_status_date');
                }
                if (!$this->indexExists('kitchen_orders', 'idx_kitchen_orders_location_status')) {
                    $table->index(['location_id', 'status'], 'idx_kitchen_orders_location_status');
                }
                if (!$this->indexExists('kitchen_orders', 'kitchen_orders_created_at_index')) {
                    $table->index('created_at');
                }
            });
        }

        // Sales payments indexes
        if (Schema::hasTable('sales_payments')) {
            Schema::table('sales_payments', function (Blueprint $table) {
                if (!$this->indexExists('sales_payments', 'idx_sales_payments_sale_status')) {
                    $table->index(['sale_id', 'status'], 'idx_sales_payments_sale_status');
                }
                if (!$this->indexExists('sales_payments', 'idx_sales_payments_method_status_date')) {
                    $table->index(['payment_method', 'status', 'created_at'], 'idx_sales_payments_method_status_date');
                }
                if (!$this->indexExists('sales_payments', 'sales_payments_created_at_index')) {
                    $table->index('created_at');
                }
            });
        }

        // Customers table indexes
        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                if (Schema::hasColumn('customers', 'location_id') && !$this->indexExists('customers', 'customers_location_id_index')) {
                    $table->index('location_id');
                }
                if (!$this->indexExists('customers', 'customers_created_at_index')) {
                    $table->index('created_at');
                }
            });
        }

        // Employees table indexes
        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table) {
                if (!$this->indexExists('employees', 'idx_employees_location_status')) {
                    $table->index(['location_id', 'status'], 'idx_employees_location_status');
                }
                if (!$this->indexExists('employees', 'employees_status_index')) {
                    $table->index('status');
                }
            });
        }

        // Purchase orders indexes
        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!$this->indexExists('purchase_orders', 'idx_po_location_status_date')) {
                    $table->index(['location_id', 'status', 'order_date'], 'idx_po_location_status_date');
                }
                if (!$this->indexExists('purchase_orders', 'idx_po_supplier_status')) {
                    $table->index(['supplier_id', 'status'], 'idx_po_supplier_status');
                }
                if (!$this->indexExists('purchase_orders', 'purchase_orders_order_date_index')) {
                    $table->index('order_date');
                }
            });
        }

        // Expenses indexes
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (!$this->indexExists('expenses', 'idx_expenses_location_date')) {
                    $table->index(['location_id', 'expense_date'], 'idx_expenses_location_date');
                }
                if (!$this->indexExists('expenses', 'idx_expenses_category_date')) {
                    $table->index(['category_id', 'expense_date'], 'idx_expenses_category_date');
                }
                if (!$this->indexExists('expenses', 'expenses_expense_date_index')) {
                    $table->index('expense_date');
                }
            });
        }

        // Attendance indexes
        if (Schema::hasTable('attendances')) {
            Schema::table('attendances', function (Blueprint $table) {
                if (!$this->indexExists('attendances', 'idx_attendances_employee_date')) {
                    $table->index(['employee_id', 'date'], 'idx_attendances_employee_date');
                }
                if (!$this->indexExists('attendances', 'idx_attendances_location_date')) {
                    $table->index(['location_id', 'date'], 'idx_attendances_location_date');
                }
                if (!$this->indexExists('attendances', 'idx_attendances_date_status')) {
                    $table->index(['date', 'status'], 'idx_attendances_date_status');
                }
            });
        }
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        // Drop indexes in reverse order
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_location_status_date');
            $table->dropIndex('idx_sales_location_date');
            $table->dropIndex('idx_sales_status_date');
            $table->dropIndex('idx_sales_customer_date');
            $table->dropIndex('idx_sales_employee_date');
            $table->dropIndex('idx_sales_payment_status');
            $table->dropIndex('sales_created_at_index');
            $table->dropIndex('sales_updated_at_index');
        });

        Schema::table('sales_items', function (Blueprint $table) {
            $table->dropIndex('idx_sale_items_sale_menu');
            $table->dropIndex('sales_items_menu_item_id_index');
            $table->dropIndex('sales_items_kitchen_order_id_index');
            $table->dropIndex('sales_items_created_at_index');
        });

        // Drop other indexes similarly...
        // (Implementation would continue for all tables)
    }
};

