<?php

namespace RTR\Http\Controllers\Web;

use Illuminate\Http\Request;
use RTR\Http\Controllers\Controller;
use Auth;
use RTR\Http\Exports\GPS;
use Maatwebsite\Excel\Facades\Excel;
class GPSReporteController extends Controller
{
     public function exportarActividades(Request $request)
    {
        $fechaInicio = $request->input('fechaInicio');
        $fechaFin = $request->input('fechaFin');
        $idRFV = $request->input('idRFV');  
        
       // 1) Obtenemos parámetros exactos
       $fechaDesde = $request->input('fechaDesde');
       $fechaHasta = $request->input('fechaHasta');
       $idRFV      = $request->input('idRFV');

      
       $nombreRFV = Auth::user()->idFabricante; 
       
        
       $fileName = "{$nombreRFV} - informe de actividades.xlsx";

        // 3) Llamamos a la export
        return Excel::download(
            new GPS($fechaDesde, $fechaHasta, $idRFV),
            $fileName
        );
    }
    
    public function descargarExcelGPS(Request $request)
    {
        $fechaInicio = $request->input('fechaDesde');
        $fechaFin = $request->input('fechaHasta');
        $idRFV = $request->input('idRFV');
        
        // Obtener datos GPS
        $datosGPS = $this->obtenerDatosGPS($idRFV, $fechaInicio, $fechaFin);
        
        $nombreArchivo = 'GPS_' . $idRFV . '_' . date('YmdHis') . '.xlsx';
        
        return Excel::download(
            new GPS($fechaInicio, $fechaFin), 
            $nombreArchivo
        );
    }
    
    protected function obtenerDatosGPS($idRFV, $fechaInicio, $fechaFin)
    {
        // Implementa la lógica para obtener los datos GPS desde tu base de datos
        // Esto es un ejemplo, ajusta según tu estructura real
        return \DB::table('t_actividades_representante')
            ->where('idRFV', $idRFV)
            ->whereBetween('fecha_actividad', [$fechaInicio, $fechaFin])
            ->get();
    }
}
