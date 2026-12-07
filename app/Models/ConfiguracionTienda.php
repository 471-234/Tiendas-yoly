<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionTienda extends Model
{
    //
     protected $table = 'configuracion_tiendas';

    protected $fillable = [
        'nombre',
        'enlace',
        'estado',
        'orden',
    ];

    protected $casts = [
        'estado' => 'boolean',
        'orden' => 'integer',
    ];
}
