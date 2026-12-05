<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'roles';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'guard_name',
        'description',
    ];

    /**
     * Users assigned to this role (via role_user pivot).
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user')->withTimestamps();
    }

    /**
     * Permissions assigned to this role (via permission_role pivot).
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role')->withTimestamps();
    }

    /**
     * Assign a permission to this role.
     */
    public function givePermissionTo(Permission|string $permission): void
    {
        $permissionModel = is_string($permission)
            ? Permission::where('name', $permission)->orWhere('slug', $permission)->firstOrFail()
            : $permission;

        $this->permissions()->syncWithoutDetaching([$permissionModel->id]);
    }

    /**
     * Revoke a permission from this role.
     */
    public function revokePermissionTo(Permission|string $permission): void
    {
        $permissionModel = is_string($permission)
            ? Permission::where('name', $permission)->orWhere('slug', $permission)->firstOrFail()
            : $permission;

        $this->permissions()->detach($permissionModel->id);
    }
}
