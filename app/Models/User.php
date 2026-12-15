<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'status' => 'active',
        'is_super_admin' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'is_super_admin',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuperAdmin(): bool
    {
        return $this->isActive() && (bool) $this->is_super_admin;
    }

    public function hasPermission(string $module, string $action): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if ($this->is_super_admin) {
            return true;
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(function (Role $role) use ($module, $action) {
                if ($role->relationLoaded('permissions')) {
                    return $role->permissions->contains(
                        fn (Permission $permission) => $permission->module === $module && $permission->action === $action
                    );
                }

                return $role->permissions()
                    ->where('module', $module)
                    ->where('action', $action)
                    ->exists();
            });
        }

        return $this->roles()
            ->whereHas('permissions', function ($query) use ($module, $action) {
                $query->where('module', $module)->where('action', $action);
            })
            ->exists();
    }

    /**
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        if (! $this->isActive()) {
            return [];
        }

        if ($this->is_super_admin) {
            return ['*'];
        }

        return $this->roles()
            ->with('permissions:id,module,action')
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->map(fn (Permission $permission) => $permission->key))
            ->unique()
            ->values()
            ->all();
    }
}