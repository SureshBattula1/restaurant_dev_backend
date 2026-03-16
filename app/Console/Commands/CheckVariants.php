<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\MenuItem;

class CheckVariants extends Command
{
    protected $signature = 'menu:check-variants';
    protected $description = 'Check which menu items should have variants but don\'t';

    public function handle()
    {
        $items = MenuItem::with('category', 'variants')->get();
        $missingVariants = [];

        foreach ($items as $item) {
            $name = strtolower($item->name);
            $cat = $item->category->slug ?? '';
            $hasVariants = $item->variants->count() > 0;
            $shouldHave = false;

            if (str_contains($name, 'biryani')) {
                $shouldHave = true;
            } elseif (str_contains($name, 'rice') && !str_contains($name, 'biryani')) {
                $shouldHave = true;
            } elseif (in_array($cat, ['curries', 'main-course'])) {
                $shouldHave = true;
            } elseif ($cat === 'beverages') {
                $shouldHave = true;
            } elseif (str_contains($name, 'soup')) {
                $shouldHave = true;
            }

            if ($shouldHave && !$hasVariants) {
                $missingVariants[] = [
                    'name' => $item->name,
                    'category' => $cat,
                    'variants_count' => 0
                ];
            }
        }

        if (empty($missingVariants)) {
            $this->info('✓ All items that should have variants have them!');
            $this->info('Total items with variants: ' . MenuItem::has('variants')->count());
        } else {
            $this->warn('Items missing variants:');
            foreach ($missingVariants as $item) {
                $this->line("  - {$item['name']} ({$item['category']})");
            }
        }

        // Summary
        $biryani = MenuItem::whereHas('category', fn($q) => $q->where('slug', 'rice-biryani'))
            ->where('name', 'like', '%biryani%')->count();
        $rice = MenuItem::whereHas('category', fn($q) => $q->where('slug', 'rice-biryani'))
            ->where('name', 'like', '%rice%')
            ->where('name', 'not like', '%biryani%')->count();
        $curries = MenuItem::whereHas('category', fn($q) => $q->whereIn('slug', ['curries', 'main-course']))->count();
        $beverages = MenuItem::whereHas('category', fn($q) => $q->where('slug', 'beverages'))->count();
        $soups = MenuItem::where('name', 'like', '%soup%')->count();

        $this->info("\nSummary:");
        $this->info("  Biryani items: {$biryani}");
        $this->info("  Rice items: {$rice}");
        $this->info("  Curry/Main items: {$curries}");
        $this->info("  Beverages: {$beverages}");
        $this->info("  Soups: {$soups}");
        $this->info("  Total should have variants: " . ($biryani + $rice + $curries + $beverages + $soups));
        $this->info("  Items with variants: " . MenuItem::has('variants')->count());

        return 0;
    }
}


