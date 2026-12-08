<?php

namespace App\Http\Controllers;

use App\Models\Sectores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SectoresController extends Controller
{
    public function data(): JsonResponse
    {
        return response()->json(
            Sectores::query()
                ->withCount('ubicaciones')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'tarifa_adicional', 'signo', 'disponibilidad'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $sector = Sectores::create($this->validateSector($request));

        return response()->json($sector, 201);
    }

    public function update(Request $request, Sectores $sectores): JsonResponse
    {
        $sectores->update($this->validateSector($request));

        return response()->json($sectores->refresh());
    }

    public function updateAvailability(Request $request, Sectores $sectores): JsonResponse
    {
        $validated = $request->validate([
            'disponibilidad' => ['required', Rule::in(['disponible', 'no disponible'])],
        ]);
        $sectores->update($validated);

        return response()->json($sectores->refresh());
    }

    private function validateSector(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'tarifa_adicional' => ['required', 'integer', 'min:0'],
            'signo' => ['required', Rule::in(['+', '-'])],
            'disponibilidad' => ['required', Rule::in(['disponible', 'no disponible'])],
        ]);
    }
}
