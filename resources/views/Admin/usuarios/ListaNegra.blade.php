@extends('layouts.main')

@section('titulo')
    Administrar Lista Negra
@stop


@section('breadcrumb')
    <li>Administrar</li>
    <li><a href="{{route('ListadoNegro')}}">Administrar Lista Negra</a></li>
    <li>Lista de Personas en la lista negra</li>
@stop

@section('Content')
    <div class="jumbotron rounded">
  

       
                
                  <crf :Empresa="{{$Empresa}}" tipo="{{$T}}"></crf>
          
       
    </div>
@endsection