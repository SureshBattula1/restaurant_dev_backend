<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasPermissions;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasPermissions, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'location_id',
        'status',
        'phone',
        'secondary_phone',
        'date_of_birth',
        'education',
        'education_details',
        'experience_years',
        'experience_details',
        'salary',
        'joining_date',
        'designation',
        'address',
        'city',
        'state',
        'postal_code',
        'emergency_contact_name',
        'emergency_contact_phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
            'joining_date' => 'date',
            'salary' => 'decimal:2',
        ];
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    /**
     * Best (highest authority) role level for this user.
     * Lower number = higher authority. Used for hierarchy: user can only manage roles/users with level greater than this.
     */
    public function getMaxRoleLevel(): int
    {
        $minLevel = $this->roles()->whereNotNull('roles.level')->min('roles.level');
        return $minLevel !== null ? (int) $minLevel : 999;
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permissions');
    }

    /**
     * Get all permissions for the user (from roles + direct user permissions)
     */
    public function getAllPermissions()
    {
        // Get permissions from roles
        $rolePermissions = $this->roles()
            ->with('permissions')
            ->get()
            ->pluck('permissions')
            ->flatten()
            ->unique('id');

        // Get direct user permissions
        $userPermissions = $this->permissions()->get();

        // Merge and return unique permissions
        return $rolePermissions->merge($userPermissions)->unique('id')->values();
    }
}
