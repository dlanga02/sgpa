<?php

namespace Database\Seeders;

use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pode ser executado quantas vezes for preciso (depois de cada bloco novo):
 * cria as permissões que ainda não existem e entrega as novas aos perfis
 * a que pertencem por defeito, sem tocar nos ajustes já feitos no ecrã de perfis.
 */
class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $created = [];
        foreach (PermissionCatalog::all() as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            if ($permission->wasRecentlyCreated) {
                $created[] = $name;
            }
        }

        foreach (['Super Administrador', 'Administrador', 'Gestor', 'Caixa', 'Leitor', 'Fiscal', 'Consumidor'] as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

            $defaults = PermissionCatalog::defaultsFor($roleName);
            $toGive   = $role->permissions()->count() === 0
                ? $defaults
                : array_values(array_intersect($defaults, $created));

            if ($toGive) {
                $role->givePermissionTo($toGive);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info(count($created) . ' permissões novas.');
    }
}
