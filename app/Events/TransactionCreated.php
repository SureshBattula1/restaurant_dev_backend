<?php

namespace App\Events;

use App\Models\CashTransaction;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TransactionCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public CashTransaction $transaction)
    {
        //
    }

    public function broadcastOn(): array
    {
        $locationId = $this->transaction->cashRegister->location_id ?? null;
        if ($locationId) {
            return [
                new Channel('location.' . $locationId),
            ];
        }
        return [];
    }

    public function broadcastAs(): string
    {
        return 'TransactionCreated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->transaction->id,
            'transaction_type' => $this->transaction->transaction_type,
            'amount' => $this->transaction->amount,
            'cash_register_id' => $this->transaction->cash_register_id,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}




