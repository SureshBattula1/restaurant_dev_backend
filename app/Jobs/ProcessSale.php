<?php

namespace App\Jobs;

use App\Models\Sale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessSale implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $saleId)
    {
        //
    }

    public function handle(): void
    {
        $sale = Sale::with('items.item')->find($this->saleId);

        if (!$sale) {
            return;
        }

        // Additional async processing can be done here
        // For example: update analytics, send notifications, etc.
    }
}




