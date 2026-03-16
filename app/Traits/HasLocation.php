<?php

namespace App\Traits;

use App\Models\Location;

trait HasLocation
{
    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function scopeForLocation($query, $locationId)
    {
        return $query->where('location_id', $locationId);
    }
}




