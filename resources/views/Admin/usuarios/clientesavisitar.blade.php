@extends('layouts.main')


@section('titulo')
    Administrar Localizacion
@stop


@section('breadcrumb')
    <li><a href="#">Administrar</a></li>
    <li>Administrar Localizacion - visitas</li>
@stop

@section('Content')
    <div class="jumbotron rounded">
        <clienterfv :Empresa="{{$Empresa}}" fabrica="{{$fabrica}}"></clienterfv>
    </div>
@endsection