<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    public function index()
    {
        $categorias = Categoria::withCount([
            'productos' => fn ($q) => $q->where('activo', true),
        ])->orderBy('nombre')->get();

        return response()->json($categorias);
    }

    public function show(Categoria $categoria)
    {
        $categoria->loadCount([
            'productos' => fn ($q) => $q->where('activo', true),
        ]);

        return response()->json($categoria);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|string|max:100|unique:categorias,nombre',
            'descripcion' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $categoria = Categoria::create($validator->validated());

        AuditLogger::log($request->user()->id_usuario, 'Creación de categoría', "Categoría {$categoria->nombre}");

        return response()->json($categoria, 201);
    }

    public function update(Request $request, Categoria $categoria)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('categorias', 'nombre')->ignore($categoria->id_categoria, 'id_categoria'),
            ],
            'descripcion' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $categoria->update($validator->validated());

        AuditLogger::log($request->user()->id_usuario, 'Edición de categoría', "Categoría {$categoria->nombre}");

        return response()->json($categoria);
    }

    public function destroy(Request $request, Categoria $categoria)
    {
        if ($categoria->productos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar la categoría porque tiene productos asociados.',
            ], 422);
        }

        $nombre = $categoria->nombre;
        $categoria->delete();

        AuditLogger::log($request->user()->id_usuario, 'Eliminación de categoría', "Categoría {$nombre}");

        return response()->json(['message' => 'Categoría eliminada.']);
    }
}
