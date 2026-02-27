<?php

namespace RTR\Http\Controllers\Web\RTR;

use Illuminate\Http\Request;
use RTR\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use RTR\modelos\TPerfile;
use RTR\modelos\TPersona;
use RTR\modelos\TPlanificadore;
use RTR\modelos\TCiclo;
use RTR\Http\Resources\AgendaRTR;
use RTR\modelos\TFrecuenciaVisita;

class AgendaController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->user = Auth::user();
            $this->perfil = TPerfile::find($this->user->idperfil);
            return $next($request);
        });
    }

    public function show_resume_agenda()
    {
        $Dhabiles= null;
        if ($this->perfil->tipo=='RFV') {
            $Cliente = $this->user->Clientes()->get();
            $Dhabiles=TCiclo::find($this->user->idciclos)->descripcion_ciclos;
            if(strtoupper($Dhabiles)=='MENSUAL'){
                $Dhabiles=20;
            } //else if($Dhabiles=='MENSUAL' || $Dhabiles=='Mensual')
        }
        else
            $Cliente = TPersona::TypeCliente()->get();

        $visitados=0;
        $Tvisit=0;
        foreach($Cliente as $item){
            if($this->perfil->tipo=='RFV'){
                $Citas=TPlanificadore::withoutGlobalScopes()->where(['idRFV'=>$this->user->idPersona,'idCliente'=>$item->idPersona,'idestatus'=>2])->get();
            }else
                $Citas=TPlanificadore::withoutGlobalScopes()->where(['idCliente'=>$item->idPersona,'idestatus'=>2])->get();$item->visitado=$Citas->count();
            if($item->visitado>0){
                $visitados+=1;
            }
            $item['dias_visita'] = $item->Dias()->get();
            //dd($item['dias_visita']);
           // dd($item->idfrecuencia);
           // obtener la frecuencia de visita
       // $frecuencia = TFrecuenciaVisita::find($item->idfrecuencia);
         
         $frecuencia = TFrecuenciaVisita::find($item->idfrecuencia);

     
     /*  if (!is_object($frecuencia)) {
                dd("Error: La frecuencia no es un objeto válido. ID Frecuencia: " . $item->idfrecuencia. " ,  ".$item->idPersona);
                
            }*/
        
        // Evitar error si la frecuencia es nula
        if ($frecuencia && !empty($frecuencia->descripcion_frecuencia_visitas)) {
            $valorFrecuencia = (float) substr($frecuencia->descripcion_frecuencia_visitas, 0, 1);
            $Tvisit += $valorFrecuencia;
         } else {
            \Log::warning("No se encontró frecuencia válida para idfrecuencia: " . $item->idfrecuencia);
          }
        }
        if($Tvisit>0){
            $ciclo=$Tvisit;
        }else {
            $ciclo = 1;
        }

        $Agenda=AgendaRTR::collection($Cliente)->toJson();
        //dd($Dhabiles);
        return view('RTR.Agenda',compact('Agenda','ciclo','visitados','Dhabiles'));
    }
}
