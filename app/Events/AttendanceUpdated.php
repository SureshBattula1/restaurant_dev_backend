<?php

namespace App\Events;

use App\Models\Attendance;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendanceUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Attendance $attendance)
    {
        //
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('location.' . $this->attendance->location_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'AttendanceUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->attendance->id,
            'employee_id' => $this->attendance->employee_id,
            'location_id' => $this->attendance->location_id,
            'status' => $this->attendance->status,
            'date' => $this->attendance->date,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}




