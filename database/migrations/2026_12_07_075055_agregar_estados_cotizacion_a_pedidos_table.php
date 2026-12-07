<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE pedidos
            MODIFY COLUMN estado ENUM(
                'pendiente_cotizacion',
                'cotizacion_enviada',
                'cotizacion_rechazada',
                'pendiente_pago',
                'anticipo_recibido',
                'solicitado_proveedor',
                'recibido_tienda',
                'listo_entrega',
                'entregado',
                'cancelado'
            ) NOT NULL DEFAULT 'pendiente_pago'
        ");
    }

    public function down(): void
    {
        if (DB::table('pedidos')->whereIn('estado', [
            'pendiente_cotizacion',
            'cotizacion_enviada',
            'cotizacion_rechazada'
        ])->exists()) {
            throw new \RuntimeException(
                'Existen pedidos con estados de cotización.'
            );
        }

        DB::statement("
            ALTER TABLE pedidos
            MODIFY COLUMN estado ENUM(
                'pendiente_pago',
                'anticipo_recibido',
                'solicitado_proveedor',
                'recibido_tienda',
                'listo_entrega',
                'entregado',
                'cancelado'
            ) NOT NULL DEFAULT 'pendiente_pago'
        ");
    }
};