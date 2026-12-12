<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    private const SUPER = 'Super Administrador';

    public function index()
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->get();

        return view('roles.index', [
            'roles' => $roles,
            'total' => count(PermissionCatalog::all()),
        ]);
    }

    public function edit(Role $role)
    {
        return view('roles.edit', [
            'role'     => $role,
            'modules'  => PermissionCatalog::MODULES,
            'actions'  => PermissionCatalog::ACTIONS,
            'granted'  => $role->name === self::SUPER
                ? PermissionCatalog::all()
                : $role->permissions->pluck('name')->all(),
            'locked'   => $role->name === self::SUPER,
        ]);
    }

    public function update(Request $request, Role $role)
    {
        abort_if($role->name === self::SUPER, 403, 'O perfil Super Administrador não pode ser alterado.');

        $old   = $role->permissions->pluck('name')->sort()->values()->all();
        $names = collect($request->input('permissions', []))
            ->intersect(PermissionCatalog::all())
            ->values()
            ->all();

        $role->syncPermissions($names);

        AuditService::log('perfil.permissoes_alteradas', $role, ['permissions' => $old], ['permissions' => collect($names)->sort()->values()->all()]);

        return redirect()->route('roles.index')->with('status', "Permissões do perfil {$role->name} guardadas.");
    }
}
