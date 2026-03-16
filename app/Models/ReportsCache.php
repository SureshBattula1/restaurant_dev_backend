<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportsCache extends Model
{
    use HasFactory;

    protected $table = 'reports_cache';

    protected $fillable = [
        'report_type',
        'location_id',
        'date_from',
        'date_to',
        'data',
        'generated_at',
        'expires_at',
    ];

    protected $casts = [
        'date_from' => 'date',
        'date_to' => 'date',
        'data' => 'array',
        'generated_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class);
    }
}




