<?php

namespace App\Http\Controllers;

use App\Models\Estacionamientos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EstacionamientosController extends Controller
{
    public function data(): JsonResponse
    {
        return response()->json(
            Estacionamientos::query()
                ->with('ubicacion.sector:id,nombre')
                ->orderBy('codigo_espacio')
                ->get(['id', 'ubicacion_id', 'codigo_espacio', 'estado', 'ocupado'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $espacio = Estacionamientos::create($this->validateSpace($request));

        return response()->json($espacio->load('ubicacion.sector:id,nombre'), 201);
    }

    public function update(Request $request, Estacionamientos $estacionamientos): JsonResponse
    {
        $this->ensureNotOccupied($estacionamientos);
        $validated = $this->validateSpace($request, $estacionamientos);

        if (
            (int) $validated['ubicacion_id'] !== (int) $estacionamientos->ubicacion_id
            && $estacionamientos->movimientos()->exists()
        ) {
            throw ValidationException::withMessages([
                'ubicacion_id' => 'No se puede cambiar de ubicación un espacio que ya tiene movimientos.',
            ]);
        }

        $estacionamientos->update($validated);

        return response()->json($estacionamientos->refresh()->load('ubicacion.sector:id,nombre'));
    }

    public function updateStatus(Request $request, Estacionamientos $estacionamientos): JsonResponse
    {
        $this->ensureNotOccupied($estacionamientos);
        $validated = $request->validate([
            'estado' => ['required', Rule::in(['disponible', 'no disponible'])],
        ]);
        $estacionamientos->update($validated);

        return response()->json($estacionamientos->refresh());
    }

    private function ensureNotOccupied(Estacionamientos $estacionamientos): void
    {
        if ($estacionamientos->ocupado) {
            throw ValidationException::withMessages([
                'estado' => 'No se puede modificar un espacio con un movimiento abierto.',
            ]);
        }
    }

    private function validateSpace(Request $request, ?Estacionamientos $espacio = null): array
    {
        $codeRule = Rule::unique('estacionamientos', 'codigo_espacio')
            ->where('ubicacion_id', $request->input('ubicacion_id'));

        if ($espacio !== null) {
            $codeRule->ignore($espacio->getKey());
        }

        return $request->validate([
            'ubicacion_id' => ['required', 'integer', 'exists:ubicaciones,id'],
            'codigo_espacio' => [
                'required',
                'string',
                'max:255',
                $codeRule,
            ],
            'estado' => ['required', Rule::in(['disponible', 'no disponible'])],
        ]);
    }
}
