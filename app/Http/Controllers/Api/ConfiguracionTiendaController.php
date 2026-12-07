<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ConfiguracionTienda;

class ConfiguracionTiendaController extends Controller
{
    //
     // MOSTRAR REDES SOCIALES ACTIVAS AL PUBLICO
    public function publicas()
    {
        $redes = ConfiguracionTienda::where('estado', true)
            ->orderBy('orden')
            ->orderBy('id')
            ->get(['id', 'nombre', 'enlace']);

        return response()->json($redes);
    }

    // LISTAR TODAS LAS REDES SOCIALES
    public function index()
    {
        $redes = ConfiguracionTienda::orderBy('orden')
            ->orderBy('id')
            ->get();

        return response()->json($redes);
    }

    // REGISTRAR UNA RED SOCIAL
    public function store(Request $request)
    {
        $datos = $this->validarDatos($request);

        $red = ConfiguracionTienda::create($datos);

        return response()->json([
            'message' => 'Red social registrada correctamente.',
            'red_social' => $red
        ], 201);
    }

    // ACTUALIZAR UNA RED SOCIAL
    public function update(Request $request, $id)
    {
        $red = ConfiguracionTienda::findOrFail($id);

        $datos = $this->validarDatos($request);

        $red->update($datos);

        return response()->json([
            'message' => 'Red social actualizada correctamente.',
            'red_social' => $red->fresh()
        ], 200);
    }

    // ELIMINAR UNA RED SOCIAL
    public function destroy($id)
    {
        $red = ConfiguracionTienda::findOrFail($id);

        $red->delete();

        return response()->json([
            'message' => 'Red social eliminada correctamente.'
        ], 200);
    }

    // VALIDAR LOS DATOS DE CONTACTO
    private function validarDatos(Request $request): array
    {
        return $request->validate([
            'nombre' => 'required|string|max:100',
            'enlace' => 'required|string|max:500|url:https',
            'estado' => 'required|boolean',
            'orden' => 'required|integer|min:0|max:9999',
        ], [
            'nombre.required' =>
                'Debe ingresar el nombre de la red social.',

            'nombre.max' =>
                'El nombre no puede superar los 100 caracteres.',

            'enlace.required' =>
                'Debe ingresar el enlace de contacto.',

            'enlace.url' =>
                'Debe ingresar un enlace válido que comience con https://.',

            'enlace.max' =>
                'El enlace no puede superar los 500 caracteres.',

            'estado.required' =>
                'Debe indicar el estado.',

            'estado.boolean' =>
                'El estado seleccionado no es válido.',

            'orden.required' =>
                'Debe indicar el orden de visualización.',

            'orden.integer' =>
                'El orden debe ser un número entero.',

            'orden.min' =>
                'El orden no puede ser negativo.',

            'orden.max' =>
                'El orden no puede superar 9999.',
        ]);
    }

}
