<?php

namespace RTR\Http\Controllers\Web;

use Illuminate\Http\Request;
use RTR\Http\Controllers\Controller;

class ContactoController extends Controller
{
    public function index()
    {
        return view('Contacto');
    }
}
