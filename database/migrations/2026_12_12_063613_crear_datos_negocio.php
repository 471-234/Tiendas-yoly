<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('datos_negocio', function (Blueprint $table) {
            $table->id();
            $table->longText('datos');
            $table->longText('logo')->nullable();
            $table->unsignedInteger('version')->default(1);
        });
        DB::table('datos_negocio')->insert(['id'=>1,'datos'=>json_encode([
            'nombre'=>'Tienda Yoly','eslogan'=>'Moda y mucho más','direccion'=>'La Ceiba, Honduras',
            'telefono'=>'','whatsapp'=>'','correo'=>'','horario'=>'','cuentas'=>[]
        ],JSON_THROW_ON_ERROR)]);
    }
    public function down(): void
    {
        Schema::dropIfExists('datos_negocio');
    }
};
