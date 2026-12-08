<?php

namespace App\Http\Controllers;

use App\Models\Ubicaciones;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UbicacionesController extends Controller
{
    public function data(): JsonResponse
    {
        return response()->json(
            Ubicaciones::query()
                ->with('sector:id,nombre')
                ->withCount(['parquimetros', 'estacionamientos'])
                ->orderBy('nombre')
                ->get(['id', 'sector_id', 'nombre', 'tarifa', 'disponibilidad'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $ubicacion = Ubicaciones::create($this->validateLocation($request));

        return response()->json($ubicacion->load('sector:id,nombre'), 201);
    }

    public function update(Request $request, Ubicaciones $ubicaciones): JsonResponse
    {
        $validated = $this->validateLocation($request, $ubicaciones);

        if (
            (int) $validated['sector_id'] !== (int) $ubicaciones->sector_id
            && $ubicaciones->estacionamientos()->whereHas('movimientos')->exists()
        ) {
            throw ValidationException::withMessages([
                'sector_id' => 'No se puede cambiar de sector una ubicación con movimientos históricos.',
            ]);
        }

        $ubicaciones->update($validated);

        return response()->json($ubicaciones->refresh()->load('sector:id,nombre'));
    }

    public function updateAvailability(Request $request, Ubicaciones $ubicaciones): JsonResponse
    {
        $validated = $request->validate([
            'disponibilidad' => ['required', Rule::in(['disponible', 'no disponible'])],
        ]);
        $ubicaciones->update($validated);

        return response()->json($ubicaciones->refresh());
    }

    private function validateLocation(Request $request, ?Ubicaciones $ubicacion = null): array
    {
        $nameRule = Rule::unique('ubicaciones', 'nombre')
            ->where('sector_id', $request->input('sector_id'));

        if ($ubicacion !== null) {
            $nameRule->ignore($ubicacion->getKey());
        }

        return $request->validate([
            'sector_id' => ['required', 'integer', 'exists:sectores,id'],
            'nombre' => [
                'required',
                'string',
                'max:255',
                $nameRule,
            ],
            'tarifa' => ['required', 'integer', 'min:0'],
            'disponibilidad' => ['required', Rule::in(['disponible', 'no disponible'])],
        ]);
    }
}
