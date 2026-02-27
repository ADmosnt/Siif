<?php

namespace RTR\Http\Resources;

use Illuminate\Http\Resources\Json\Resource;
use Illuminate\Support\Facades\Auth;
use RTR\modelos\TFrecuenciaVisita;
use RTR\modelos\TRankingCliente;
use RTR\modelos\TEspecialidade;
use RTR\modelos\TPlanificadore;

class AgendaRTR extends Resource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $user = Auth::user();

        // Obtener la frecuencia de visita
        $frecuenciaVisita = TFrecuenciaVisita::find($this->idfrecuencia);

        // Definir la frecuencia con un valor por defecto si no se encuentra
        // Puedes usar '0', 'N/A', o un caracter que tenga sentido en tu UI
        $frecuenciaChar = $frecuenciaVisita
                          ? substr($frecuenciaVisita->descripcion_frecuencia_visitas, 0, 1)
                          : '0'; // <-- Aquí puedes cambiar a 'N/A' si prefieres texto.
                                // Usar '0' o '1' (si 1 es una frecuencia base) podría ser mejor si esperas un número en la UI.


        return [
            'idRFV' => $user->nombre_completo_razon_social,
            'nombre_completo_razon_social' => $this->nombre_completo_razon_social,
            'idranking' => TRankingCliente::withoutGlobalScopes()->find($this->idranking)->descripcion_ranking_cliente,
            'idactividad_negocio' => TEspecialidade::find($this->idactividad_negocio)->descripcion_especialidad,
            'iddias_visita' =>[],
            'idhorarios' =>[],
            'brick' => [],
            'frecuencia' => $frecuenciaChar, // Usamos la variable preparada
            'visitado' => TPlanificadore::withoutGlobalScopes()->where(['idRFV'=>$user->idPersona,'idCliente'=>$this->idPersona,'idestatus'=>2])->get()->count(),
            'dias_visita' => $this->Dias()->get(),
            'horarios' => $this->Horarios()->get()
        ];
    }
}