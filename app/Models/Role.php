<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'level',
    ];

    /**
     * Scope: roles that the given user is allowed to assign (strictly lower in hierarchy).
     * Assignable = roles with level > user's best (min) role level.
     */
    public function scopeAssignableByUser($query, User $user)
    {
        $maxLevel = $user->getMaxRoleLevel();
        return $query->whereNotNull('level')->where('level', '>', $maxLevel);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_roles');
    }
}




