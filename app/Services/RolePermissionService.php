<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RolePermissionService
{
    public function updateSecretaryCmsPermission(User $admin, bool $enabled): void
    {
        if (! $admin->hasRole('admin_utama') || ! $admin->hasPermission('roles.manage')) {
            throw ValidationException::withMessages(['permission' => 'Hanya Admin Utama yang dapat mengatur permission tambahan Sekdes.']);
        }

        $sekdes = Role::query()->where('slug', 'sekdes')->firstOrFail();
        $cmsPermission = Permission::query()->where('slug', 'cms.manage')->firstOrFail();
        $enabled ? $sekdes->permissions()->syncWithoutDetaching([$cmsPermission->id]) : $sekdes->permissions()->detach($cmsPermission->id);
    }
}
