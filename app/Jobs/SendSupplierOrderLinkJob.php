<?php

namespace App\Jobs;

use App\Models\PurchaseOrder;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendSupplierOrderLinkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public PurchaseOrder $purchaseOrder
    ) {}

    public function handle(WhatsAppService $whatsAppService): void
    {
        $supplier = $this->purchaseOrder->supplier;
        $phone = $supplier->getEffectiveWhatsappNumber();

        if (!$phone) {
            return;
        }

        $baseUrl = config('app.frontend_url', config('app.url'));
        $link = rtrim($baseUrl, '/') . '/supplier-order/' . $this->purchaseOrder->secure_token;

        $message = "Your order {$this->purchaseOrder->po_number} is ready. "
            . "Please fill quantities and price: {$link}";

        $whatsAppService->sendTextMessage($phone, $message);
    }
}
