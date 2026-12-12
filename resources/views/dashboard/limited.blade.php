@extends('layouts.app')

@section('title', 'Início')

@section('content')
<div class="sg-pagehead">
    <div>
        <h1>Olá, {{ auth()->user()->name }}</h1>
        <p>A sua conta está activa.</p>
    </div>
</div>
<div class="card">
    <div class="sg-empty">
        @can('portal.access')
            O portal do consumidor, com facturas, pagamentos e recibos, será disponibilizado numa próxima fase.
        @else
            O seu perfil ainda não tem acesso a nenhum módulo. Peça ao administrador para atribuir permissões.
        @endcan
    </div>
</div>
@endsection
