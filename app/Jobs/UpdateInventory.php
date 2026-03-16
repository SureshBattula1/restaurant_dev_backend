<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class UpdateInventory implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $itemId, public int $locationId)
    {
        //
    }

    public function handle(): void
    {
        // Clear inventory cache
        Cache::forget("inventory.{$this->itemId}.{$this->locationId}");
        Cache::forget("inventory.low_stock.{$this->locationId}");
    }
}




