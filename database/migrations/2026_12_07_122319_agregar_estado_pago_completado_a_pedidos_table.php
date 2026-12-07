<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE pedidos MODIFY COLUMN estado ENUM(
                'pendiente_cotizacion',
                'cotizacion_enviada',
                'cotizacion_rechazada',
                'pendiente_pago',
                'pago_completado',
                'anticipo_recibido',
                'solicitado_proveedor',
                'recibido_tienda',
                'listo_entrega',
                'entregado',
                'cancelado'
            ) NOT NULL DEFAULT 'pendiente_pago'
        ");

        // ACTUALIZAR PEDIDOS NORMALES YA PAGADOS
        DB::statement("
            UPDATE pedidos
            SET estado = 'pago_completado'
            WHERE tipo_pedido = 'normal'
            AND estado = 'pendiente_pago'
            AND total > 0
            AND total <= (
                SELECT COALESCE(SUM(pagos.monto), 0)
                FROM pagos
                WHERE pagos.pedido_id = pedidos.id
                AND pagos.estado = 'confirmado'
            )
        ");
    }

    public function down(): void
    {
        DB::table('pedidos')
            ->where('estado', 'pago_completado')
            ->update(['estado' => 'pendiente_pago']);

        DB::statement("
            ALTER TABLE pedidos MODIFY COLUMN estado ENUM(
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
};
