<?php

namespace App\Http\Controllers;

use App\Models\Vehiculos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehiculosController extends Controller
{
    public function data(): JsonResponse
    {
        return response()->json(
            Vehiculos::query()
                ->with('cliente:id,rut,nombre')
                ->orderBy('patente')
                ->get(['id', 'cliente_id', 'patente', 'tipo_vehiculo', 'estado'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $vehiculo = Vehiculos::create($this->validateVehicle($request));

        return response()->json($vehiculo->load('cliente:id,rut,nombre'), 201);
    }

    public function update(Request $request, Vehiculos $vehiculos): JsonResponse
    {
        $vehiculos->update($this->validateVehicle($request, $vehiculos));

        return response()->json($vehiculos->refresh()->load('cliente:id,rut,nombre'));
    }

    public function updateStatus(Request $request, Vehiculos $vehiculos): JsonResponse
    {
        $validated = $request->validate([
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ]);
        $vehiculos->update($validated);

        return response()->json($vehiculos->refresh());
    }

    private function validateVehicle(Request $request, ?Vehiculos $vehiculo = null): array
    {
        $plateRule = Rule::unique('vehiculos', 'patente');

        if ($vehiculo !== null) {
            $plateRule->ignore($vehiculo->getKey());
        }

        return $request->validate([
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'patente' => ['required', 'string', 'max:255', $plateRule],
            'tipo_vehiculo' => ['required', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [
            'patente.unique' => 'Ya existe un vehículo con esta patente.',
        ]);
    }
}
