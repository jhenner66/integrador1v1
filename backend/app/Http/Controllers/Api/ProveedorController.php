<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proveedor;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProveedorController extends Controller
{
    public function index()
    {
        $proveedores = Proveedor::withCount('pedidos')->orderBy('nombre')->get();

        return response()->json($proveedores);
    }

    public function show(Proveedor $proveedor)
    {
        $proveedor->loadCount('pedidos')->load([
            'pedidos' => fn ($q) => $q->orderByDesc('fecha')->limit(10),
        ]);

        return response()->json($proveedor);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|string|max:150',
            'contacto' => 'nullable|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'direccion' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $proveedor = Proveedor::create($validator->validated());

        AuditLogger::log($request->user()->id_usuario, 'Creación de proveedor', "Proveedor {$proveedor->nombre}");

        return response()->json($proveedor, 201);
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'sometimes|required|string|max:150',
            'contacto' => 'nullable|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'direccion' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $proveedor->update($validator->validated());

        AuditLogger::log($request->user()->id_usuario, 'Edición de proveedor', "Proveedor {$proveedor->nombre}");

        return response()->json($proveedor);
    }

    public function destroy(Request $request, Proveedor $proveedor)
    {
        if ($proveedor->pedidos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar el proveedor porque tiene pedidos registrados.',
            ], 422);
        }

        $nombre = $proveedor->nombre;
        $proveedor->delete();

        AuditLogger::log($request->user()->id_usuario, 'Eliminación de proveedor', "Proveedor {$nombre}");

        return response()->json(['message' => 'Proveedor eliminado.']);
    }
}
