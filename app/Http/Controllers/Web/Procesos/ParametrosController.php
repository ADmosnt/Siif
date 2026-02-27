<?php

namespace RTR\Http\Controllers\Web\Procesos;

use Illuminate\Http\Request;
use RTR\Http\Controllers\Controller;

class ParametrosController extends Controller
{
    public function index(){
        return view('Procesos.Parametros');
    }

}
