@extends('layouts.header')

@section('main')
    <div class="row mt-3 mr-2">
        <div class="col-2 mt-1">
            @include('layouts.menu')
        </div>
        <div class="col-10">
            <!-- Título y breadcrumb -->
            <div class="position-absolute panel-title">
                <div class="titulo-opcion3">
                    <h3 class="text-center">@yield('titulo')</h3>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <ul class="breadcrumb">
                        @yield('breadcrumb')
                    </ul>
                </div>
            </div>
            
            <!-- Contenido principal -->
            <div class="position-relative"> 
                @yield('Content')
            </div>
        </div>
    </div>
    @yield('Footer')
@endsection

@section('script')
    <!-- Scripts de inicialización FUERA del template -->
    <script>
        new Vue({
            el: '#app',
            vuetify: new Vuetify(),
            data: {
                searchmuestras: '',
                headers_tablas: {
                    clientes: [
                        { text: 'ID RFV', value: 'idRFV' },
                        { text: 'Nombre', value: 'nombre_completo_razon_social' },
                        { text: 'Ranking', value: 'idranking' },
                        { text: 'Actividad', value: 'idactividad_negocio' },
                        { text: 'Días Visita', value: 'dias_visita' },
                        { text: 'Horarios', value: 'horarios' },
                        { text: 'Visitas', value: 'visitado' }
                    ]
                },
                loading: false
            }
        });
    </script>
@endsection