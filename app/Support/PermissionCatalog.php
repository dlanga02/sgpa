<?php

namespace App\Support;

/**
 * Catálogo central de permissões do SGPA.
 * Nome da permissão = "<modulo>.<accao>", por exemplo "customers.create".
 */
class PermissionCatalog
{
    public const ACTIONS = [
        'view'      => 'Ver',
        'create'    => 'Criar',
        'edit'      => 'Editar',
        'delete'    => 'Eliminar',
        'print'     => 'Imprimir',
        'cancel'    => 'Anular',
        'reverse'   => 'Estornar',
        'manage'    => 'Gerir',
        'access'    => 'Aceder',
        'authorize' => 'Autorizar excepções',
        'approve'   => 'Aprovar',
    ];

    public const MODULES = [
        'dashboard'      => ['Painel',                ['view']],
        'customers'      => ['Consumidores',          ['view', 'create', 'edit', 'delete']],
        'connections'    => ['Ligações de água',      ['view', 'create', 'edit', 'delete']],
        'meters'         => ['Contadores',            ['view', 'create', 'edit']],
        'readings'       => ['Leituras',              ['view', 'create', 'edit', 'authorize']],
        'tariffs'        => ['Tarifas',               ['view', 'create', 'edit']],
        'invoices'       => ['Facturação',            ['view', 'create', 'print', 'cancel']],
        'payments'       => ['Pagamentos',            ['view', 'create', 'reverse']],
        'proofs'         => ['Comprovativos',         ['view', 'create', 'approve']],
        'receipts'       => ['Recibos',               ['view', 'print']],
        'debts'          => ['Dívidas e cobranças',   ['view', 'manage']],
        'cash'           => ['Caixa',                 ['manage']],
        'disconnections' => ['Cortes',                ['view', 'create']],
        'reconnections'  => ['Restabelecimentos',     ['view', 'create']],
        'complaints'     => ['Reclamações',           ['view', 'create', 'edit']],
        'reports'        => ['Relatórios',            ['view']],
        'users'          => ['Utilizadores',          ['view', 'create', 'edit']],
        'roles'          => ['Perfis e permissões',   ['manage']],
        'settings'       => ['Configurações',         ['manage']],
        'audit'          => ['Auditoria',             ['view']],
        'portal'         => ['Portal do consumidor',  ['access']],
    ];

    /** @return string[] */
    public static function all(): array
    {
        $names = [];
        foreach (self::MODULES as $module => [, $actions]) {
            foreach ($actions as $action) {
                $names[] = "$module.$action";
            }
        }

        return $names;
    }

    /** Permissões por perfil (o Super Administrador recebe tudo). */
    public static function defaultsFor(string $role): array
    {
        $all  = self::all();
        $only = fn (array $modules) => array_values(array_filter(
            $all,
            fn ($p) => in_array(explode('.', $p)[0], $modules, true)
        ));

        return match ($role) {
            'Super Administrador' => $all,
            'Administrador'       => array_values(array_diff($all, ['roles.manage'])),
            'Gestor'              => array_merge(
                $only(['dashboard', 'customers', 'connections', 'invoices', 'debts', 'reports', 'complaints', 'tariffs']),
                ['meters.view', 'readings.view', 'payments.view', 'receipts.view', 'receipts.print',
                 'readings.authorize', 'disconnections.view', 'reconnections.view', 'proofs.view']
            ),
            'Caixa'               => array_merge(
                $only(['payments', 'receipts', 'cash', 'proofs']),
                ['dashboard.view', 'customers.view', 'invoices.view', 'debts.view']
            ),
            'Leitor'              => [
                'dashboard.view', 'customers.view', 'connections.view',
                'meters.view', 'readings.view', 'readings.create',
            ],
            'Fiscal'              => array_merge(
                $only(['disconnections', 'reconnections']),
                ['dashboard.view', 'customers.view', 'connections.view', 'complaints.view', 'debts.view']
            ),
            'Consumidor'          => ['portal.access'],
            default               => [],
        };
    }
}
