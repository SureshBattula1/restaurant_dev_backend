<?php

namespace App\Events;

use App\Models\Expense;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ExpenseUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Expense $expense)
    {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('location.' . $this->expense->location_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ExpenseUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->expense->id,
            'amount' => $this->expense->amount,
            'description' => $this->expense->description,
            'location_id' => $this->expense->location_id,
            'category_id' => $this->expense->category_id,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}




