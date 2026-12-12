<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ProductoImagenController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\DetallePedidoController;
use App\Http\Controllers\Api\CuotaController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\AceptacionTerminoController;
use App\Http\Controllers\Api\ConfiguracionTiendaController;
use App\Http\Controllers\Api\DatosNegocioController;
use App\Http\Controllers\Api\CarritoClienteController;
use App\Http\Controllers\Api\PerfilAdminController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// RUTAS PUBLICAS DE AUTENTICACION

Route::post('/registro', [AuthController::class, 'registro'])
    ->middleware('throttle:5,1');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// CERRAR SESION

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');

// CONSULTAS PUBLICAS DEL CATALOGO

// CATEGORIAS
Route::get('/categorias', [CategoriaController::class, 'index']);
Route::get('/categorias/{id}', [CategoriaController::class, 'show']);

// PRODUCTOS
Route::get('/productos', [ProductoController::class, 'index']);
Route::get('/productos/{id}', [ProductoController::class, 'show']);

// IMAGENES DE PRODUCTOS
Route::get('/productos/{producto_id}/imagenes', [
    ProductoImagenController::class, 'index'
]);

Route::get('/imagenes/{id}', [
    ProductoImagenController::class, 'show'
]);

// SEGUIMIENTO DE PEDIDOS
Route::get('/pedidos/seguimiento/{codigo}', [
    PedidoController::class, 'seguimiento'
])->middleware('throttle:10,1');

// REGISTRO DE PEDIDOS Y ACEPTACION DE TERMINOS
Route::post('/pedidos', [PedidoController::class, 'store']);

Route::post('/aceptaciones-terminos', [
    AceptacionTerminoController::class, 'store'
]);

// CONSULTA PUBLICA DE REDES SOCIALES
Route::get('/redes-sociales', [
    ConfiguracionTiendaController::class, 'publicas'
]);

// INFORMACIÓN PÚBLICA DEL NEGOCIO
Route::get('/negocio', [
    DatosNegocioController::class, 'publico'
]);

Route::get('/negocio/logo', [
    DatosNegocioController::class, 'logo'
]);

// RUTAS PARA USUARIOS AUTENTICADOS

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/pedidos/{id}/plan-cuotas', [CuotaController::class, 'crearPlan'])->whereNumber('id');


   // CARRITO PERSISTENTE DEL CLIENTE

    Route::get('/carrito', [
        CarritoClienteController::class, 'ver'
    ]);

    Route::put('/carrito', [
        CarritoClienteController::class, 'guardar'
    ]);

    Route::post('/carrito/confirmar', [
        CarritoClienteController::class, 'confirmar'
    ]);

    // PEDIDOS
    Route::get('/pedidos', [PedidoController::class, 'index']);

    // CUENTAS BANCARIAS PARA CLIENTES
    Route::get('/negocio/cuentas', [ DatosNegocioController::class, 'cuentas']);

    Route::get('/pedidos/{id}', [
        PedidoController::class, 'show'
    ])->whereNumber('id');

    Route::put('/pedidos/{id}/cancelar', [PedidoController::class, 'cancelar'])
    ->whereNumber('id');

    Route::get('/pedidos/{id}/finanzas', [
        PedidoController::class, 'finanzasPedido'
    ])->whereNumber('id');

    // ACEPTAR COTIZACION
    Route::put('/pedidos/{id}/cotizacion/aceptar', [
        PedidoController::class, 'aceptarCotizacion'
    ])->whereNumber('id');
    

    // RECHAZAR COTIZACION
    Route::put('/pedidos/{id}/cotizacion/rechazar', [
        PedidoController::class, 'rechazarCotizacion'
    ])->whereNumber('id');

    // DETALLES DE PEDIDOS
    Route::get('/pedidos/{pedido_id}/detalles', [
        DetallePedidoController::class, 'index'
    ]);

    Route::get('/detalles', [DetallePedidoController::class, 'index']);
    Route::get('/detalles/{id}', [DetallePedidoController::class, 'show']);
    Route::post('/detalles', [DetallePedidoController::class, 'store']);
    Route::put('/detalles/{id}', [DetallePedidoController::class, 'update']);
    Route::delete('/detalles/{id}', [DetallePedidoController::class, 'destroy']);

    // CUOTAS
    Route::get('/cuotas', [CuotaController::class, 'index']);
    Route::get('/cuotas/{id}', [CuotaController::class, 'show']);

    // PAGOS
    Route::get('/pagos', [PagoController::class, 'index']);
    Route::get('/pagos/{id}', [PagoController::class, 'show']);
    Route::post('/pagos', [PagoController::class, 'store']);

    Route::get('/pagos/{id}/comprobante', [
        PagoController::class, 'descargarComprobante'
    ])->whereNumber('id');

            // ACEPTACIONES DE TERMINOS
            Route::get('/aceptaciones-terminos', [
                AceptacionTerminoController::class, 'index'
            ]);

            // CONSULTAR TÉRMINOS DEL ANTICIPO
        Route::get('/pedidos/{id}/terminos-anticipo', [
            AceptacionTerminoController::class, 'terminosAnticipo'
        ])->whereNumber('id');

        // ACEPTAR TÉRMINOS DEL ANTICIPO
        Route::post('/pedidos/{id}/terminos-anticipo', [
            AceptacionTerminoController::class, 'aceptarTerminosAnticipo'
        ])->whereNumber('id');
            // PERFIL PERSONAL DEL CLIENTE
            Route::get('/mi-perfil', [
                ClienteController::class, 'miPerfil'
            ]);

    Route::put('/mi-perfil', [
        ClienteController::class, 'actualizarMiPerfil'
    ]);

        // CAMBIAR CONTRASEÑA DEL CLIENTE
    Route::put('/mi-perfil/clave',
        \App\Http\Controllers\Api\CambiarClaveController::class
    )->middleware('throttle:5,1');

});


// RUTAS EXCLUSIVAS PARA ADMINISTRADORES

Route::middleware(['auth:sanctum', 'admin'])->group(function () {


    Route::post('/pedidos/{id}/recordatorio-pago', [CuotaController::class, 'recordar'])->whereNumber('id');


    // PERFIL DE LA ADMINISTRADORA
Route::middleware(['auth:sanctum', 'admin', 'throttle:10,1'])
    ->put('/admin/mi-perfil', [
        PerfilAdminController::class,
        'actualizar'
    ]);

    // CATEGORIAS
    Route::post('/categorias', [CategoriaController::class, 'store']);
    Route::put('/categorias/{id}', [CategoriaController::class, 'update']);
    Route::delete('/categorias/{id}', [CategoriaController::class, 'destroy']);

    // PRODUCTOS E INVENTARIO
    Route::post('/productos', [ProductoController::class, 'store']);
    Route::put('/productos/{id}', [ProductoController::class, 'update']);
    Route::delete('/productos/{id}', [ProductoController::class, 'destroy']);

    // IMAGENES DE PRODUCTOS
    Route::post('/imagenes', [
        ProductoImagenController::class, 'store'
    ]);

    Route::put('/imagenes/{id}/principal', [
        ProductoImagenController::class, 'establecerPrincipal'
    ]);

    Route::delete('/imagenes/{id}', [
        ProductoImagenController::class, 'destroy'
    ]);

    // CLIENTES
    Route::get('/clientes', [ClienteController::class, 'index']);
    Route::get('/clientes/{id}', [ClienteController::class, 'show']);
    Route::put('/clientes/{id}', [ClienteController::class, 'update']);
    Route::delete('/clientes/{id}', [ClienteController::class, 'destroy']);

    // ACTUALIZAR ESTADO DEL PEDIDO
    Route::put('/pedidos/{id}', [
        PedidoController::class, 'actualizarEstado'
    ]);

    // REGISTRAR COTIZACION PERSONALIZADA
    Route::put('/pedidos/{id}/cotizar', [
        PedidoController::class, 'cotizar'
    ])->whereNumber('id');

    // VISUALIZAR FOTOGRAFIA DE REFERENCIA
    Route::get('/pedidos/{pedido_id}/detalles/{detalle_id}/referencia', [
        PedidoController::class, 'verReferenciaImagen'
    ])->whereNumber('pedido_id')->whereNumber('detalle_id');

    // CUOTAS
    Route::post('/cuotas', [CuotaController::class, 'store']);
    Route::put('/cuotas/{id}', [CuotaController::class, 'update']);
    Route::delete('/cuotas/{id}', [CuotaController::class, 'destroy']);

    // PAGOS: CONFIRMAR O RECHAZAR
    Route::put('/pagos/{id}/confirmar', [
        PagoController::class, 'confirmar'
    ]);

    Route::put('/pagos/{id}/rechazar', [
        PagoController::class, 'rechazar'
    ]);

    // RESUMEN DE PEDIDOS
    Route::get('/pedidos/resumen', [
        PedidoController::class, 'resumenEstados'
    ]);

    // FECHAS DE ENTREGA
    Route::put('/pedidos/{id}/fecha-entrega', [
        PedidoController::class, 'actualizarFechaEntrega'
    ]);

    Route::get('/pedidos/{id}/fecha-entrega', [
        PedidoController::class, 'consultarFechaEntrega'
    ]);

    // AGENDA ADMINISTRATIVA
    Route::get('/agenda', [
        PedidoController::class, 'agenda'
    ]);

    // CALENDARIO
    Route::get('/calendario', [
        PedidoController::class, 'calendario'
    ]);

    // ADMINISTRACION DE REDES SOCIALES
    Route::get('/admin/redes-sociales', [
        ConfiguracionTiendaController::class, 'index'
    ]);

    Route::post('/admin/redes-sociales', [
        ConfiguracionTiendaController::class, 'store'
    ]);

    Route::put('/admin/redes-sociales/{id}', [
        ConfiguracionTiendaController::class, 'update'
    ])->whereNumber('id');

    Route::delete('/admin/redes-sociales/{id}', [
        ConfiguracionTiendaController::class, 'destroy'
    ])->whereNumber('id');


        // CONFIGURACIÓN DEL NEGOCIO
    Route::get('/admin/negocio', [
        DatosNegocioController::class, 'ver'
    ]);

    Route::put('/admin/negocio', [
        DatosNegocioController::class, 'guardar'
    ]);

});
