@extends('layouts.main')

@section('titulo')
    Listado de Reportes
@stop

@section('breadcrumb')
    @if((Auth::user()->idperfil==4 || Auth::user()->idperfil==2) && Auth::user()->idFabricante != 'SIIF')
        <li><a href="#">{{Auth::user()->idFabricante}}</a></li>
    @endif
    <li><a href="#">Real Time Report (RTR)</a></li>
    <li>Listado de Reportes</li>
@stop

@section('Content')
    <div id="app">
        <report-list></report-list>
    </div>
@stop

@section('script')
    <script src="{{ mix('js/app.js') }}"></script>
@stop