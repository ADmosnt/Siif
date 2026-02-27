@extends('layouts.main')


@section('titulo')
    Lista de Clientes
@stop


@section('breadcrumb')
    <li><a href="#">Real Time Report (RTR)</a></li>
    <li>Lista de Clientes</li>
@stop


@section('Content')

<div id="app">
    <clientes-lista
        :clientes='{{ $Agenda }}'
        :ciclo="{{ $ciclo }}"
        :Dhabiles="{{ $Dhabiles ?? 0 }}"
        :visitados="{{ $visitados }}"
    />
</div>

@endsection

@section('script')

@endsection
