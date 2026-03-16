<?php

namespace App\Events;

use App\Models\SalaryPayment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SalaryProcessed implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public SalaryPayment $salary)
    {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('location.' . $this->salary->location_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'SalaryProcessed';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->salary->id,
            'employee_id' => $this->salary->employee_id,
            'location_id' => $this->salary->location_id,
            'net_salary' => $this->salary->net_salary,
            'salary_month' => $this->salary->salary_month,
            'salary_year' => $this->salary->salary_year,
            'status' => $this->salary->status,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}




