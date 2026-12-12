<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {

            $table->boolean('inventario_descontado')
                ->default(false);

        });
    }

    public function down(): void
    {
        if (
            DB::table('pedidos')
                ->where('inventario_descontado', true)
                ->exists()
        ) {
            throw new RuntimeException(
                'Revisá los pedidos con inventario descontado antes de retirar esta columna.'
            );
        }

        Schema::table('pedidos', function (Blueprint $table) {

            $table->dropColumn('inventario_descontado');

        });
    }
};