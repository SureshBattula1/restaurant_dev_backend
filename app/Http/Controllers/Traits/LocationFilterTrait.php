<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Http\Request;

trait LocationFilterTrait
{
    /**
     * Get location ID for filtering queries
     * 
     * SECURITY: Only superadmin can access all branches or filter by location_id.
     * All other users are forced to use their assigned location_id.
     * 
     * @param Request $request
     * @return int|null Returns location_id for filtering, null means all branches (superadmin only)
     */
    protected function getLocationId(Request $request): ?int
    {
        $user = auth()->user();
        
        // ONLY superadmin can access all branches or filter by location_id
        if ($user->isSuperAdmin()) {
            $locationId = $request->get('location_id');
            // Convert empty string, null, or "undefined" (from frontend) to null for "all branches" option
            if ($locationId === '' || $locationId === null || $locationId === 'undefined') {
                return null;
            }
            $id = (int) $locationId;
            return $id > 0 ? $id : null;
        }
        
        // SECURITY: All other users MUST use their assigned location
        // Ignore location_id parameter from request to prevent manipulation
        if (!$user->location_id) {
            throw new \Exception('User must be assigned to a location');
        }
        
        return $user->location_id;
    }
    
    /**
     * Apply location filter to query builder
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param Request $request
     * @param string $locationColumn Column name for location_id (default: 'location_id')
     * @return \Illuminate\Database\Eloquent\Builder
     */
    protected function applyLocationFilter($query, Request $request, string $locationColumn = 'location_id')
    {
        $locationId = $this->getLocationId($request);
        
        if ($locationId !== null) {
            $query->where($locationColumn, $locationId);
        }
        
        return $query;
    }
}

