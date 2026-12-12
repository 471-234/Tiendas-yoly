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

            $table->boolean('plan_cliente')
                ->default(false);

            $table->dateTime('recordatorio_pago')
                ->nullable();

        });
    }

    public function down(): void
    {
        if (
            DB::table('pedidos')
                ->where('plan_cliente', true)
                ->orWhereNotNull('recordatorio_pago')
                ->exists()
        ) {
            throw new RuntimeException(
                'Hay planes o recordatorios registrados. Revisalos antes de revertir.'
            );
        }

        Schema::table('pedidos', function (Blueprint $table) {

            $table->dropColumn([
                'plan_cliente',
                'recordatorio_pago'
            ]);

        });
    }
};