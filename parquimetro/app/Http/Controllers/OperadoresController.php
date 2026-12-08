<?php

namespace App\Http\Controllers;

use App\Models\Operadores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperadoresController extends Controller
{
    public function index(): View
    {
        return view('welcome');
    }

    public function data(): JsonResponse
    {
        $operadores = Operadores::query()
            ->orderBy('nombre')
            ->get(['id', 'Rut', 'nombre', 'estado']);

        return response()->json($operadores);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'Rut' => ['required', 'string', 'max:255', Rule::unique('operadores', 'Rut')],
            'nombre' => ['required', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [
            'Rut.required' => 'El RUT es obligatorio.',
            'Rut.unique' => 'Ya existe un operador con este RUT.',
            'nombre.required' => 'El nombre es obligatorio.',
            'estado.required' => 'Selecciona un estado.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ]);

        $operador = Operadores::create($validated);

        return response()->json($operador, 201);
    }

    public function update(Request $request, Operadores $operadores): JsonResponse
    {
        $validated = $request->validate([
            'Rut' => [
                'required',
                'string',
                'max:255',
                Rule::unique('operadores', 'Rut')->ignore($operadores->getKey()),
            ],
            'nombre' => ['required', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [
            'Rut.required' => 'El RUT es obligatorio.',
            'Rut.unique' => 'Ya existe un operador con este RUT.',
            'nombre.required' => 'El nombre es obligatorio.',
            'estado.required' => 'Selecciona un estado.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ]);

        $operadores->update($validated);

        return response()->json($operadores->refresh());
    }

    public function updateStatus(Request $request, Operadores $operadores): JsonResponse
    {
        $validated = $request->validate([
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [
            'estado.required' => 'Selecciona un estado.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ]);

        $operadores->update($validated);

        return response()->json($operadores->refresh());
    }
}
