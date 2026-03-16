<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;

class ReseedMenuItems extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'menu:reseed {--force : Force reseed without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove all menu items and variants, then re-run seeder to create fresh data with variants';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (!$this->option('force')) {
            if (!$this->confirm('This will delete all menu items, variants, and related sale items. Continue?')) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        $this->info('Starting menu items reseed...');

        DB::transaction(function () {
            // Count before deletion
            $menuItemCount = MenuItem::count();
            $variantCount = MenuItemVariant::count();
            $saleItemCount = SaleItem::whereNotNull('menu_item_id')->count();

            $this->info("Found: {$menuItemCount} menu items, {$variantCount} variants, {$saleItemCount} sale items");

            // Delete sale items first (foreign key constraint)
            $this->info('Deleting sale items...');
            SaleItem::whereNotNull('menu_item_id')->delete();
            $this->info('✓ Sale items deleted');

            // Delete variants (foreign key constraint)
            $this->info('Deleting variants...');
            MenuItemVariant::query()->delete();
            $this->info('✓ Variants deleted');

            // Delete menu items
            $this->info('Deleting menu items...');
            MenuItem::query()->delete();
            $this->info('✓ Menu items deleted');

            $this->info('All menu items and variants cleared.');
        });

        $this->info('Running RestaurantDataSeeder...');
        $this->call('db:seed', [
            '--class' => 'RestaurantDataSeeder',
            '--force' => true,
        ]);

        // Count after seeding
        $menuItemCount = MenuItem::count();
        $variantCount = MenuItemVariant::count();
        $itemsWithVariants = MenuItem::has('variants')->count();

        $this->info("✓ Seeding completed!");
        $this->info("Created: {$menuItemCount} menu items");
        $this->info("Created: {$variantCount} variants");
        $this->info("Items with variants: {$itemsWithVariants}");

        return 0;
    }
}


