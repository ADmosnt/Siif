<?php

namespace RTR\Http\Controllers\Web\Consultas;

use Illuminate\Http\Request;
use RTR\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use RTR\modelos\TCiudade;
use RTR\modelos\TEstado;
use RTR\modelos\TPerfile;
use RTR\modelos\TPersona;
use RTR\modelos\TRankingCliente;
use RTR\modelos\TTipoActividade;
use RTR\modelos\TTipoIncidente;
use RTR\modelos\TEspecialidade;
use RTR\modelos\TZona;
use RTR\modelos\TBrickRuta;
use RTR\modelos\TOrdene;
use RTR\modelos\TEstatusOrdene;
use RTR\modelos\TFactura;
use Carbon\Carbon;
use PDF;

class ReporteBasicoController extends Controller
{

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            $this->perfil = TPerfile::find($this->user->idperfil);
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        /* General */
        if($this->perfil->tipo == 'ADM' || $this->perfil->tipo == 'OPE'){
            $fabrica = $request->session()->get('user.teams');
        }else
            $fabrica=$this->user->idFabricante;

        if($this->perfil->tipo == 'SUP')
            $RFV=TPersona::where('idsupervisor',$this->user->idPersona)->get();
        else
            $RFV=TPersona::withoutGlobalScopes()->where('idFabricante',$fabrica)->TypeRFV()->get();

        /* Reportes */
        $ranking=TRankingCliente::withoutGlobalScopes()->where('idFabricante',$fabrica)->get();
        $actividades = TTipoActividade::withoutGlobalScopes()->where('idFabricante',$fabrica)->get();
        $incidentes = TTipoIncidente::withoutGlobalScopes()->where('idFabricante',$fabrica)->get();
        $especialidades = TEspecialidade::all();
        $zona=TZona::withoutGlobalScopes()->where('idFabricante',$fabrica)->get();
        $brick=TBrickRuta::withoutGlobalScopes()->where('idFabricante',$fabrica)->get();

        /*Ordenes*/
        $Mayorista=TPersona::withoutGlobalScopes()->where('idFabricante',$fabrica)->TypeMayorista()->get();
        $ordenes=TOrdene::all(['idorden']);
        $estatus = TEstatusOrdene::withoutGlobalScopes()->where('idFabricante',$fabrica)->get();

        /*Facturas*/
        $facturas=TFactura::all(['idfactura']);
        return view('Consultas.Reportes',compact('RFV','ranking','actividades','incidentes','especialidades','zona','brick','estatus','ordenes','Mayorista','facturas','fabrica'));
    }


    public function Reporte_PDF(Request $request)
    {
            $title = $request->titulo;
            $fecha = Carbon::now();
            $operaciones = 0;
    
            // HTML base
            $html = "
            <!DOCTYPE html>
            <html>
            <body style='margin:0px; font-size:13px'>
                <table style='border:solid 1px black; width:100%'>
                    <tr>
                        <td style='width:15%'>
                            <img src='" . public_path('img/logo.png') . "' style='height:105px; width:145px'>
                        </td>
                        <td style='width:80%'>
                            <table style='width:100%'>
                                <tr align='left'>
                                    <th style='font-size:15px'>SERVICIOS INTEGRALES IF.</th>
                                </tr>
                                <tr>
                                    <td>SOLICITANTE</td>
                                    <td style='text-align:right'>" . strtoupper(optional($this->user)->nombre_completo_razon_social ?? 'N/A') . "</td>
                                </tr>
                                <tr>
                                    <td>SUPERVISOR</td>
                                    <td style='text-align:right'>" . strtoupper(optional(TPersona::find($this->user->idsupervisor ?? 0))->nombre_completo_razon_social ?? 'N/A') . "</td>
                                </tr>
                                <tr>
                                    <td>FECHA DE SOLICITUD</td>
                                    <td style='text-align:right'>" . $fecha->format('Y-m-d') . "</td>
                                </tr>
                                <tr>
                                    <td>EMPRESA</td>
                                    <td style='text-align:right'>" . strtoupper(optional(TPersona::find($this->user->idempresa_Grupo ?? 0))->nombre_completo_razon_social ?? 'N/A') . "</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
                <h3 style='text-align:center; width:100%'>RESULTADOS DE LA BUSQUEDA DE " . strtoupper($title) . ".</h3>
            ";
    
            // Agrega cabeceras y datos
            $html .= "<table style='width:100%'><tr>";
            foreach ($request->cabecera as $cab) {
                $html .= "<th>" . strtoupper($cab['text']) . "</th>";
            }
            $html .= "</tr>";
    
            foreach ($request->busqueda as $bus) {
                $html .= "<tr>";
                foreach ($request->cabecera as $cab) {
                    $value = $cab['value'];
                    if (strpos($value, '.')) {
                        list($parent, $child) = explode('.', $value);
                        $html .= "<td>" . ($bus[$parent][$child] ?? 'N/A') . "</td>";
                    } else {
                        $html .= "<td>" . ($bus[$value] ?? 'N/A') . "</td>";
                    }
                }
                $html .= "</tr>";
                $operaciones++;
            }

        if(count($request->filtros)>=1){
            $html=trim($html,'<tr>').
            '</table>
            <table style="border: solid 1px black; width:100%; margin-top:20px" >
                <tr>
                    <th style="font-size:15px">
                        FILTROS APLICADOS
                    </th>
                </tr>
                <tr>';
            foreach($request->filtros as $key=>$fil){
                if (($key+1) % 3 === 0){
                    $html.='</tr><tr>';
                }
                $html.='<td><strong>'.strtoupper($fil['nombre']).':</strong></td><td>'.strtoupper($fil['contenido']).'</td>';
            }
        }
        if($request->tipo=='o' || $request->tipo=='f'){
        $html.='</tr>
            </table>
            <table style="width:100%; border:solid black 1px; margin-top:10px">
            <tr>
                <td><strong>
                    TOTAL OPERACIONES:
                </strong></td>
                <td>'.
                    $operaciones.
                '</td>
                <td><strong>
                    TOTAL UNIDADES:
                </strong></td>
                <td>'.
                    $request->unidades.
                '</td>
                <td><strong>
                    MONTO TOTAL:
                </strong></td>
                <td>'.
                    $request->total.
                '</td>
            </tr>
        </table>';
        }
        if($request->tipo=='g'){
            $html.='</tr>
            </table>
            <table style="width:100%; border:solid black 1px; margin-top:10px">
            <tr>
                <td><strong>
                    ORDENES ESPERADAS:
                </strong></td>
                <td>'.
                $request->OE.
                '</td>
                <td><strong>
                    TOTAL ESPERADO:
                </strong></td>
                <td>'.
                $request->unidades.
                '</td>
                <td><strong>
                    ORDENES FACTURADAS:
                </strong></td>
                <td>'.
                $request->OF.
                '</td>
                <td><strong>
                    TOTAL FACTURADO:
                </strong></td>
                <td>'.
                $request->total.
                '</td>
            </tr>
        </table>';
        }
        if($request->fechaIni!="" || $request->fechaFin!=""){
            $html.='</tr>
            </table>
            <table style="width:100%; border:solid black 1px; margin-top:10px">
                <tr>
                    <td><strong>
                        FECHA INICIO:
                    </strong></td>
                    <td>'.
                        $request->fechaIni.
                    '</td>
                    <td><strong>
                        FECHA FIN:
                    </strong></td>
                    <td>'.
                        $request->fechaFin.
                    '</td>
                </tr>
            </table>
            </body>
            </html>';
        }else{
            $html.='</tr>
            </table>
            </body>
            </html>';
        }



       return  PDF::loadHtml($html)->setPaper('a4', 'landscape')->stream('Reporte.pdf');


    }

}
