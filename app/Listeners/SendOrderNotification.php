<?php

namespace App\Listeners;

use App\Events\KitchenOrderCreated;
use App\Services\NotificationService;

class SendOrderNotification
{
    public function __construct(private NotificationService $notificationService)
    {
        //
    }

    public function handle(KitchenOrderCreated $event): void
    {
        $this->notificationService->sendKitchenOrderNotification($event->order);
    }
}




