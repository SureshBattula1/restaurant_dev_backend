<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'location_id',
        'date',
        'check_in_time',
        'check_out_time',
        'total_hours',
        'status',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'total_hours' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function calculateHours()
    {
        if ($this->check_in_time && $this->check_out_time) {
            $checkIn = Carbon::parse($this->check_in_time);
            $checkOut = Carbon::parse($this->check_out_time);
            $hours = $checkOut->diffInHours($checkIn);
            $minutes = $checkOut->diffInMinutes($checkIn) % 60;
            return $hours + ($minutes / 60);
        }
        return 0;
    }

    public function isLate($expectedCheckIn = '09:00:00')
    {
        if (!$this->check_in_time) {
            return false;
        }
        
        $checkInTime = Carbon::parse($this->check_in_time)->format('H:i:s');
        return $checkInTime > $expectedCheckIn;
    }

    public function isAbsent()
    {
        return $this->status === 'absent' || (!$this->check_in_time && !$this->check_out_time);
    }

    public function updateTotalHours()
    {
        $this->total_hours = $this->calculateHours();
        $this->save();
    }
}
