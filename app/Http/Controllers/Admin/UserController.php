<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Events\UserCreated;
use App\Events\UserUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use HasDataTable;

    public function index(Request $request)
    {
        try {
            $user = auth()->user();
            $locationId = $request->get('location_id');
            $isSuperAdmin = $user->isSuperAdmin();

            $params = $this->parseDataTableParams($request);
            list($page, $perPage) = $this->getPaginationParams($request);

            // OPTIMIZATION: Load only needed fields and relationships
            $query = \App\Models\User::with([
                'location:id,name,code',
                'roles:id,name,slug'
            ])
            ->select('id', 'name', 'email', 'phone', 'location_id', 'status',
                     'designation', 'salary', 'created_at', 'updated_at', 'deleted_at');
            
            // Only show non-deleted users by default
            // If 'include_deleted' parameter is set, show all including deleted
            if (!$request->has('include_deleted') || !$request->get('include_deleted')) {
                $query->whereNull('deleted_at');
            }

            // Apply location filter
            if ($locationId !== null && $locationId !== '') {
                $query->where('location_id', $locationId);
            } elseif (!$isSuperAdmin) {
                // Non-super admin can only see users from their location
                $query->where('location_id', $user->location_id);
            }

            // Role hierarchy: non-super-admin sees only users strictly below their level
            if (!$isSuperAdmin) {
                $maxLevel = $user->getMaxRoleLevel();
                $query->whereRaw(
                    '(SELECT COALESCE(MIN(r.level), 999) FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = users.id) > ?',
                    [$maxLevel]
                );
            }

            // Apply search
            if ($params['search']) {
                $this->applySearch($query, $params['search'], ['name', 'email', 'phone']);
            }

            // Apply filters
            $this->applyFilters($query, $request, [
                'status' => 'status',
                'role_id' => function($query, $value) {
                    $query->whereHas('roles', function($q) use ($value) {
                        $q->where('roles.id', $value);
                    });
                }
            ]);

            // Apply sorting
            $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

            // Default sort
            if (!$params['sort_by']) {
                $query->orderBy('name');
            }

            $users = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json($this->formatDataTableResponse($users));
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve users',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'location_id' => 'nullable|exists:locations,id',
            'phone' => 'nullable|string|max:20',
            'secondary_phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'education' => 'nullable|string|max:255',
            'education_details' => 'nullable|string',
            'experience_years' => 'nullable|integer|min:0',
            'experience_details' => 'nullable|string',
            'salary' => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
            'designation' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'location_id' => $validated['location_id'] ?? null,
            'status' => 'active',
        ];

        // Add optional fields
        $optionalFields = [
            'phone', 'secondary_phone', 'date_of_birth', 'education', 'education_details',
            'experience_years', 'experience_details', 'salary', 'joining_date', 'designation',
            'address', 'city', 'state', 'postal_code', 'emergency_contact_name', 'emergency_contact_phone'
        ];

        foreach ($optionalFields as $field) {
            if (isset($validated[$field])) {
                $userData[$field] = $validated[$field];
            }
        }

        $currentUser = auth()->user();
        $assignableRoleIds = \App\Models\Role::assignableByUser($currentUser)->pluck('id')->toArray();
        foreach ($validated['roles'] as $roleId) {
            if (!in_array($roleId, $assignableRoleIds)) {
                return response()->json([
                    'message' => 'You can only assign roles lower than your own.',
                ], 403);
            }
        }

        $user = \App\Models\User::create($userData);

        $user->roles()->attach($validated['roles']);

        event(new UserCreated($user->fresh()));

            return response()->json([
                'message' => 'User created successfully',
                'user' => $user->load('location', 'roles'),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create user',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $currentUser = auth()->user();
            $user = \App\Models\User::findOrFail($id);

            if (!$currentUser->isSuperAdmin() && $user->getMaxRoleLevel() <= $currentUser->getMaxRoleLevel()) {
                return response()->json([
                    'message' => 'You can only edit users with roles lower than your own.',
                ], 403);
            }

            $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'password' => 'nullable|string|min:8',
            'location_id' => 'nullable|exists:locations,id',
            'phone' => 'nullable|string|max:20',
            'secondary_phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'education' => 'nullable|string|max:255',
            'education_details' => 'nullable|string',
            'experience_years' => 'nullable|integer|min:0',
            'experience_details' => 'nullable|string',
            'salary' => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
            'designation' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'status' => 'sometimes|in:active,inactive',
            'roles' => 'sometimes|array',
            'roles.*' => 'exists:roles,id',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        if (isset($validated['roles'])) {
            if (!$currentUser->isSuperAdmin()) {
                $assignableRoleIds = \App\Models\Role::assignableByUser($currentUser)->pluck('id')->toArray();
                foreach ($validated['roles'] as $roleId) {
                    if (!in_array($roleId, $assignableRoleIds)) {
                        return response()->json([
                            'message' => 'You can only assign roles lower than your own.',
                        ], 403);
                    }
                }
            }
            $user->roles()->sync($validated['roles']);
        }

        // Sync employee salary if user salary is updated
        if (isset($validated['salary']) && $validated['salary'] > 0) {
            $person = \App\Models\Person::where('email', $user->email)->first();
            if ($person) {
                $employee = \App\Models\Employee::where('person_id', $person->id)->first();
                if ($employee) {
                    $employee->salary = $validated['salary'];
                    $employee->save();
                }
            }
        }

        event(new UserUpdated($user->fresh()));

            return response()->json([
                'message' => 'User updated successfully',
                'user' => $user->fresh()->load('location', 'roles'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update user',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy($id)
    {
        try {
            $currentUser = auth()->user();
            $user = \App\Models\User::findOrFail($id);

            if ($user->id === $currentUser->id) {
                return response()->json([
                    'message' => 'You cannot delete your own account'
                ], 403);
            }

            if (!$currentUser->isSuperAdmin() && $user->getMaxRoleLevel() <= $currentUser->getMaxRoleLevel()) {
                return response()->json([
                    'message' => 'You can only delete users with roles lower than your own.',
                ], 403);
            }

            // Soft delete the user
            $user->delete();

            return response()->json(['message' => 'User deleted successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete user',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function restore($id)
    {
        try {
            $currentUser = auth()->user();
            $user = \App\Models\User::withTrashed()->findOrFail($id);

            if (!$currentUser->isSuperAdmin() && $user->getMaxRoleLevel() <= $currentUser->getMaxRoleLevel()) {
                return response()->json([
                    'message' => 'You can only restore users with roles lower than your own.',
                ], 403);
            }

            $user->restore();

            return response()->json([
                'message' => 'User restored successfully',
                'user' => $user->fresh()->load('location', 'roles')
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to restore user',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}

