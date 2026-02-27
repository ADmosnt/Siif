<?php
/**
 * Created by PhpStorm.
 * User: usuario1
 * Date: 12/04/2018
 * Time: 03:35 PM
 */

namespace RTR\ExcelExport\PersonaFormato;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ClienteFormato implements FromCollection, WithMultipleSheets
{
    use Exportable, RegistersEventListeners;
    private  $sheets = [];
    private static $fabricante;
    
    public function __construct($fabricante){
         self::$fabricante = $fabricante;
     }
    public function sheets(): array
    {
        $sheets[] = new PersonaInformacion();
        $sheets[] = new PersonaTabla(self::$fabricante);
        $sheets[] = new ReglasFormato();
        return $sheets;
    }

    public function collection()
    {
        return collect($sheets[1].collection());
    }

    public function title(): string
    {
        return 'Persona';
    }

}