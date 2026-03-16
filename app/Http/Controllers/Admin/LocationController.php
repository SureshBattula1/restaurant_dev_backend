<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Only Super Admin can create or update locations.
     * Non-super users can only see their own assigned location.
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'message' => 'Unauthorized'
                ], 401);
            }

            // OPTIMIZATION: Load only needed fields
            if ($user->isSuperAdmin()) {
                // Super admin can see all locations
                $locations = \App\Models\Location::select('id', 'name', 'code', 'address', 'phone', 'email', 'status', 'created_at', 'updated_at')
                    ->where('status', 'active')
                    ->get();
            } else {
                // Other users can only see their own location
                if (!$user->location_id) {
                    return response()->json([
                        'message' => 'Your account is not assigned to any location. Please contact the administrator.'
                    ], 400);
                }

                $locations = \App\Models\Location::select('id', 'name', 'code', 'address', 'phone', 'email', 'status', 'created_at', 'updated_at')
                    ->where('id', $user->location_id)
                    ->get();
            }

            return response()->json($locations);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve locations',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user || !$user->isSuperAdmin()) {
                return response()->json([
                    'message' => 'Only Super Admin can create locations.'
                ], 403);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'code' => 'required|string|unique:locations,code',
                'address' => 'nullable|string',
                'phone' => 'nullable|string',
                'email' => 'nullable|email',
                'settings' => 'nullable|array',
            ]);

            $location = \App\Models\Location::create($validated);

            return response()->json([
                'message' => 'Location created successfully',
                'location' => $location,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create location',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $user = $request->user();
            if (!$user || !$user->isSuperAdmin()) {
                return response()->json([
                    'message' => 'Only Super Admin can update locations.'
                ], 403);
            }

            $location = \App\Models\Location::findOrFail($id);

            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'code' => 'sometimes|string|unique:locations,code,' . $id,
                'address' => 'nullable|string',
                'phone' => 'nullable|string',
                'email' => 'nullable|email',
                'status' => 'sometimes|in:active,inactive',
                'settings' => 'nullable|array',
            ]);

            $location->update($validated);

            return response()->json([
                'message' => 'Location updated successfully',
                'location' => $location->fresh(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Location not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update location',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
