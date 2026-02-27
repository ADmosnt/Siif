<?php

namespace RTR\Http\Controllers\Web;

use RTR\modelos\TCiudade;
use RTR\modelos\TEspecialidade;
use Illuminate\Http\Request;
use RTR\Http\Controllers\Controller;
use RTR\modelos\TEstado;
use RTR\modelos\TPerfile;
use RTR\modelos\TPersona;
use RTR\modelos\TBrickRuta;
use RTR\modelos\TZona;
use RTR\modelos\TCiclo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon; 
class ConsultReporteController extends Controller
{
    //
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            $this->perfil = TPerfile::find($this->user->idperfil);
            return $next($request);
        });
    }

   public function obtenerRFVsActividadesRepresentantes()
{
    // Obtener el idFabricante del usuario autenticado
    $idFabricante = Auth::user()->idFabricante; // Asumiendo que el modelo de usuario tiene el campo idFabricante

    // Consultar los RFVs relacionados con el idFabricante
    $rfvs = \DB::table('t_actividades_representante AS a')
        ->select('a.idRFV', 'p.nombre_completo_razon_social') // Seleccionar el idRFV
        ->distinct() // Asegurarse de que no haya duplicados
        ->join('t_personas AS p', 'a.idRFV', '=', 'p.idPersona')
        ->whereNotNull('a.idRFV') // Asegurarse de que idRFV no sea nulo
        ->where('a.idFabricante', $idFabricante) // Filtrar por el idFabricante
        ->get();

    // Retornar los resultados como JSON
    return response()->json($rfvs);
}

    public function obtenerCoordenadas(Request $request)
    {
        $idRFV = $request->input('idRFV');
        $fechaDesde = $request->input('fechaDesde');
        $fechaHasta = $request->input('fechaHasta');

        $desde = Carbon::parse ($fechaDesde)->startOfDay();
        $hasta = Carbon::parse ($fechaHasta)->endOfDay();

        $coordenadas = DB::table('t_actividades_representante AS a')
            ->select('a.idCliente', 'a.fecha_actividad', 'a.observaciones_cliente', 'p.nombre_completo_razon_social AS nombre_cliente','e.descripcion AS nombre_especialidad', 'ta.descripcion_tipo_actividades AS nombre_actividad', 
                DB::raw('CAST(a.coordenadas_l AS DECIMAL(10,7)) AS latitud'), 
                DB::raw('CAST(a.coordenadas_a AS DECIMAL(10,7)) AS longitud'))
            ->leftJoin('t_personas AS p', 'a.idCliente', '=', 'p.idPersona')
            ->leftJoin('t_tipo_especialidad AS e', 'p.idespecialidad', '=', 'e.idespecialidad')
            ->leftJoin('t_tipo_actividades AS ta', 'a.idtipo_actividades', '=', 'ta.idtipo_actividades')

            ->where('a.idRFV', $idRFV)
            ->whereBetween('a.fecha_actividad', [$desde, $hasta])
            ->whereNotNull('a.coordenadas_l')
            ->whereNotNull('a.coordenadas_a')
            ->get();
        return response()->json($coordenadas);
    }
    public function index()
    {
        /* General */
        $RFV=TPersona::TypeRFV()->get();

        /* Reportes */
        $ranking=TRankingCliente::all();
        $actividades = TTipoActividade::all();
        $incidentes = TTipoIncidente::all();
        $especialidades = TEspecialidade::all();
        $zona=TZona::all();
        $brick=TBrickRuta::all();

        /*Ordenes*/
        $Mayorista=TPersona::TypeMayorista()->get();
        $ordenes=TOrdene::all(['idorden']);
        $estatus = TEstatusOrdene::all();
        /*Facturas*/
        $facturas=TFactura::all(['idfactura']);
        return view('Home',compact('RFV','ranking','actividades','incidentes','especialidades','zona','brick','estatus','ordenes','Mayorista','facturas'));
    }

    public function consulGerencial(Request $request)
    {
        /* General */
        if($this->perfil->tipo == 'ADM' || $this->perfil->tipo == 'OPE'){
            $fabrica = $request->session()->get('user.teams');
        }else
            $fabrica=$this->user->idFabricante;

        $zona=TZona::withoutGlobalScopes()->where('idFabricante',$fabrica)->get(); 
        foreach ($zona as $item){
            $item->idestado=TEstado::find($item->idestado)->nombreCiudad;
            $item->idciudad=TCiudade::find($item->idciudad)->nombreCiudad;
        }
        $brick=TBrickRuta::withoutGlobalScopes()->where('idFabricante',$fabrica)->get();/*get(['idbrick','Descripcion'])*/;

        /* Personas */
        $sup=TPersona::withoutGlobalScopes()->where('idFabricante',$fabrica)->where('idgrupo_persona','SUP')->get(['idPersona','nombre_completo_razon_social']);
        $rfv=TPersona::withoutGlobalScopes()->where('idFabricante',$fabrica)->where('idgrupo_persona','RFV')->get(['idPersona','nombre_completo_razon_social']);
       //dd( $request->session());

      //  return view('Consultas.Gerencial',compact('zona','brick','ciclo','sup','rfv','fabrica'));
        return view('Consultas.Gerencial',compact('zona','brick','sup','rfv','fabrica'));
    }
}
