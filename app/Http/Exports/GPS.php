<?php
namespace RTR\Http\Exports;

use RTR\modelos\TActividadesRepresentante;
use Maatwebsite\Excel\Concerns\{
    FromCollection, WithHeadings, WithMapping, ShouldAutoSize
};
use Illuminate\Support\Carbon;
use Auth;

class GPS implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $desde, $hasta, $idRFV, $fabricante;

    public function __construct($fechaDesde, $fechaHasta, $idRFV)
    {
        // Convertimos a Carbon para abarcar todo el rango
        $this->desde      = Carbon::parse($fechaDesde)->startOfDay();
        $this->hasta      = Carbon::parse($fechaHasta)->endOfDay();
        $this->idRFV      = $idRFV;
        $this->fabricante = Auth::user()->idFabricante;
    }

    public function collection()
    {
        // 1) arrancamos sin scopes en caso de que haya un global
        return TActividadesRepresentante::withoutGlobalScopes()
            // 2) cargamos solo relaciones necesarias
            ->with(['RFV', 'Cliente', 'Tipo'])
            // 3) filtramos
            ->where('idFabricante', $this->fabricante)
            ->where('idRFV', $this->idRFV)
            ->whereBetween('fecha_actividad', [$this->desde, $this->hasta])
            ->orderBy('fecha_actividad','desc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'RFV',
            'Cliente',
            'Tipo de actividad',
            'Observaciones',
            'Fecha',
            'Coordenadas (Latitud)',
            'Coordenadas (Longitud)',
        ];
    }

    public function map($row): array
    {
        return [
            // 1) Nombre completo del RFV
            $row->RFV->nombre_completo_razon_social ?? 'N/A',
            // 2) Cliente: idPersona o nombre
            $row->Cliente->nombre_completo_razon_social ?? $row->idCliente,
            // 3) Tipo de actividad
            $row->Tipo->descripcion_tipo_actividades ?? 'N/A',
            // 4) Observaciones
            $row->observaciones_cliente,
            // 5) Fecha
            $row->fecha_actividad,
            // 6) Latitud
            $row->coordenadas_l,
            // 7) Longitud
            $row->coordenadas_a,
        ];
    }
}
