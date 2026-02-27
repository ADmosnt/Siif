<?php

namespace RTR\Http\Controllers\Admin\especialidades;

use Illuminate\Http\Request;
use RTR\modelos\TEspecialidade;
use RTR\Http\Controllers\Controller;
use Validator;
class especialidadcontroller extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        $especialidades=TEspecialidade::where('estatus','=','1');


         return response()->json(['especialidades'=>($especialidades->count()==0)?$especialidades->get():'no hay ninguna especialidad en el sistema'],200);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {    $validators=Validator::make($request->all(),TEspecialidade::$validators);

           if($validators->fails())
               return response()->json($validators->errors()->all(),404);
          
         TEspecialidade::create([
             'id'=>$request->id,
             'descripcion_especialidad'=>$request->descripcion,
             'estatus'=>1
         ]);
           
           return response()->json(['success'=>'especialidad agregada'],200);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request)
    {      
        $validators=Validator::make($request->all(),array('id'=>TEspecialidade::$validators['id']));
        
                   if($validators->fails())
                       return response()->json($validators->errors()->all(),404);
        //
        $especialidad=TEspecialidade::find($request->id);
        if($especialidad->count()==0)
            return response()->json(['error'=>'especialidad no encontrada'],404);

        $especialidad->update([
            
             'descripcion_especialidad'=>$request->descripcion
         ]);
           
            return response()->json(['success'=>'especialidad actualizada'],200);
    }

    /**
     * Remove the specified resource from storage.
     *Editado por: Armando Lozada - 12/02/2025 a las 11:06a.m
     *Permite eliminar un registro de las especialidades
     * 
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        // Buscar la especialidad por ID y estatus activo (1 significa que está activa)
        $especialidad = TEspecialidade::where('id', $request->id)
                                      ->where('estatus', 1)
                                      ->first(); // Obtener el primer resultado que coincida
    
        // Si no se encuentra la especialidad, devolver un mensaje de error con código 404
        if (!$especialidad) {
            return response()->json(['error' => 'Especialidad no encontrada'], 404);
        }
    
        // Actualizar el campo 'estatus' a 0 en lugar de eliminar el registro físicamente
        $especialidad->update(['estatus' => 0]);
    
        // Devolver una respuesta de éxito en formato JSON
        return response()->json(['success' => 'Especialidad eliminada'], 200);
    }

}
