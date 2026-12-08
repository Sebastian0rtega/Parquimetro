<?php

namespace App\Http\Controllers;

use App\Models\Clientes;
use App\Rules\UniqueChileanRut;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientesController extends Controller
{
    public function data(): JsonResponse
    {
        return response()->json(
            Clientes::query()
                ->withCount('vehiculos')
                ->orderBy('nombre')
                ->get(['id', 'rut', 'nombre', 'telefono', 'correo', 'estado'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $cliente = Clientes::create($this->validateClient($request));

        return response()->json($cliente, 201);
    }

    public function update(Request $request, Clientes $clientes): JsonResponse
    {
        $clientes->update($this->validateClient($request, $clientes));

        return response()->json($clientes->refresh());
    }

    public function updateStatus(Request $request, Clientes $clientes): JsonResponse
    {
        $validated = $request->validate([
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ]);
        $clientes->update($validated);

        return response()->json($clientes->refresh());
    }

    private function validateClient(Request $request, ?Clientes $cliente = null): array
    {
        $rutRule = new UniqueChileanRut(
            'clientes',
            $cliente?->getKey(),
            'Ya existe un cliente con este RUT.'
        );
        $emailRule = Rule::unique('clientes', 'correo');

        if ($cliente !== null) {
            $emailRule->ignore($cliente->getKey());
        }

        return $request->validate([
            'rut' => ['bail', 'required', 'string', 'max:255', $rutRule],
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:255', $emailRule],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [
            'correo.email' => 'Ingresa un correo válido.',
            'correo.unique' => 'Ya existe un cliente con este correo.',
        ]);
    }
}
