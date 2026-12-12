<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recibos_yoly', function (Blueprint $table) {
            $table->foreignId('pago_id')
                ->constrained('pagos')
                ->restrictOnDelete();

            $table->primary('pago_id');
            $table->longText('datos');
        });
    }

    public function down(): void
    {
        if (DB::table('recibos_yoly')->exists()) {
            throw new RuntimeException(
                'Hay recibos emitidos. No se puede borrar el historial.'
            );
        }

        Schema::dropIfExists('recibos_yoly');
    }
};