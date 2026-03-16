<?php

namespace App\Jobs;

use App\Models\Item;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendLowStockAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Item $item, public int $locationId)
    {
        //
    }

    public function handle(NotificationService $notificationService): void
    {
        $notificationService->sendLowStockAlert($this->item, $this->locationId);
    }
}




