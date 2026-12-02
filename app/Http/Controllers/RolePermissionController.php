<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSecretaryCmsPermissionRequest;
use App\Models\Role;
use App\Services\RolePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RolePermissionController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('admin_utama') && $request->user()->hasPermission('roles.manage'), 403);

        return view('accounts.roles', [
            'roles' => Role::query()->with('permissions')->orderBy('id')->get(),
            'secretaryCanManageCms' => Role::query()->where('slug', 'sekdes')->whereHas('permissions', fn ($query) => $query->where('slug', 'cms.manage'))->exists(),
        ]);
    }

    public function updateSecretaryCms(UpdateSecretaryCmsPermissionRequest $request, RolePermissionService $service): RedirectResponse
    {
        $service->updateSecretaryCmsPermission($request->user(), $request->boolean('enabled'));

        return back()->with('success', 'Permission CMS Sekdes diperbarui.');
    }
}
