<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\KitchenOrderCreated;
use App\Events\KitchenOrderStatusChanged;
use App\Events\LowStockAlert;
use App\Listeners\UpdateKitchenDisplay;
use App\Listeners\DeductInventoryFromRecipe;
use App\Listeners\SendOrderNotification;
use App\Jobs\SendLowStockAlert as SendLowStockAlertJob;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        KitchenOrderCreated::class => [
            UpdateKitchenDisplay::class,
            DeductInventoryFromRecipe::class,
            SendOrderNotification::class,
        ],
        KitchenOrderStatusChanged::class => [
            UpdateKitchenDisplay::class,
        ],
        LowStockAlert::class => [
            SendLowStockAlertJob::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}




