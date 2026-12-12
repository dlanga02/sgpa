@php
    $operation = [
        ['Painel',             'bi-speedometer2',        'dashboard',            null],
        ['Consumidores',       'bi-people',              'customers.index',      'customers.view'],
        ['Ligações de água',   'bi-diagram-3',           'connections.index',    'connections.view'],
        ['Contadores',         'bi-stopwatch',           'meters.index',         'meters.view'],
        ['Leituras',           'bi-journal-check',       'readings.index',       'readings.view'],
        ['Tarifas',            'bi-tags',                'tariffs.index',        'tariffs.view'],
        ['Facturação',         'bi-receipt',             'invoices.index',       'invoices.view'],
        ['Pagamentos',         'bi-cash-coin',           'payments.index',       'payments.view'],
        ['Comprovativos',      'bi-file-earmark-image',  'proofs.index',         'proofs.view'],
        ['Recibos',            'bi-file-earmark-text',   'receipts.index',       'receipts.view'],
        ['Caixa',              'bi-safe',                'cash.index',           'cash.manage'],
        ['Dívidas',            'bi-exclamation-diamond', 'debts.index',          'debts.view'],
        ['Cortes',             'bi-slash-circle',        'disconnections.index', 'disconnections.view'],
        ['Restabelecimentos',  'bi-arrow-repeat',        'reconnections.index',  'reconnections.view'],
        ['Reclamações',        'bi-chat-left-text',      'complaints.index',     'complaints.view'],
        ['Relatórios',         'bi-bar-chart-line',      'reports.index',        'reports.view'],
    ];
    $admin = [
        ['Utilizadores',         'bi-person-gear', 'users.index',    'users.view'],
        ['Perfis e permissões',  'bi-shield-lock', 'roles.index',    'roles.manage'],
        ['Auditoria',            'bi-clipboard-data', 'audit.index', 'audit.view'],
        ['Configurações',        'bi-gear',        'settings.index', 'settings.manage'],
    ];
    $portal = [
        ['O meu painel',    'bi-house',            'portal.home',          'portal.access'],
        ['Facturas',        'bi-receipt',          'portal.invoices',      'portal.access'],
        ['Pagamentos',      'bi-cash-coin',        'portal.payments',      'portal.access'],
        ['Consumo',         'bi-droplet-half',     'portal.consumption',   'portal.access'],
        ['Comprovativos',   'bi-cloud-arrow-up',   'portal.proofs',        'portal.access'],
        ['Notificações',    'bi-bell',             'portal.notifications', 'portal.access'],
        ['Reclamações',     'bi-chat-left-text',   'portal.complaints',    'portal.access'],
    ];
    $preview      = session()->has('portal_preview') && ! auth()->user()->customer_id;
    $isPortalUser = $preview || (auth()->user()->can('portal.access') && ! auth()->user()->can('dashboard.view'));
    $groups = $isPortalUser
        ? [['O meu espaço', $portal]]
        : [['Operação', $operation], ['Administração', $admin]];
@endphp

<a href="{{ route('dashboard') }}" class="sg-brand">
    <img src="{{ asset('images/logo.svg') }}" alt="">
    <span><strong>{{ \App\Models\Setting::get('brand.name') }}</strong><small>{{ \App\Models\Setting::get('brand.tagline') }}</small></span>
</a>

<nav class="sg-nav">
    @foreach ($groups as [$group, $items])
        @php $visible = collect($items)->filter(fn ($i) => $i[3] === null || auth()->user()->can($i[3]) || ($preview && str_starts_with($i[2], 'portal.'))); @endphp
        @if ($visible->isNotEmpty())
            <div class="sg-nav-group">{{ $group }}</div>
            @foreach ($visible as [$label, $icon, $route, $perm])
                @if (Route::has($route))
                    @php
                        $base   = \Illuminate\Support\Str::before($route, '.');
                        $active = str_starts_with($route, 'portal.')
                            ? request()->routeIs($route, substr($route, 0, -1) . '*')
                            : request()->routeIs($base, $base . '.*');
                    @endphp
                    <a href="{{ route($route) }}" class="{{ $active ? 'active' : '' }}">
                        <i class="bi {{ $icon }}"></i>{{ $label }}
                    </a>
                @else
                    <span class="is-soon" title="Disponível numa próxima fase"><i class="bi {{ $icon }}"></i>{{ $label }}</span>
                @endif
            @endforeach
        @endif
    @endforeach
</nav>

<div class="sg-sidefoot">{{ \App\Models\Setting::get('brand.name') }} · versão {{ config('app.version', '0.1') }}</div>
