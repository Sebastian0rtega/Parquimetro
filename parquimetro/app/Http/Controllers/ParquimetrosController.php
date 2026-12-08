<?php

namespace App\Http\Controllers;

use App\Models\Parquimetros;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ParquimetrosController extends Controller
{
    public function data(): JsonResponse
    {
        return response()->json(
            Parquimetros::query()
                ->with('ubicacion.sector:id,nombre')
                ->orderBy('codigo')
                ->get(['id', 'ubicacion_id', 'codigo', 'descripcion', 'disponibilidad'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $parquimetro = Parquimetros::create($this->validateMeter($request));

        return response()->json($parquimetro->load('ubicacion.sector:id,nombre'), 201);
    }

    public function update(Request $request, Parquimetros $parquimetros): JsonResponse
    {
        $parquimetros->update($this->validateMeter($request, $parquimetros));

        return response()->json($parquimetros->refresh()->load('ubicacion.sector:id,nombre'));
    }

    public function updateAvailability(Request $request, Parquimetros $parquimetros): JsonResponse
    {
        $validated = $request->validate([
            'disponibilidad' => ['required', Rule::in(['disponible', 'no disponible'])],
        ]);
        $parquimetros->update($validated);

        return response()->json($parquimetros->refresh());
    }

    private function validateMeter(Request $request, ?Parquimetros $parquimetro = null): array
    {
        $codeRule = Rule::unique('parquimetros', 'codigo');

        if ($parquimetro !== null) {
            $codeRule->ignore($parquimetro->getKey());
        }

        return $request->validate([
            'ubicacion_id' => ['required', 'integer', 'exists:ubicaciones,id'],
            'codigo' => [
                'required',
                'string',
                'max:255',
                $codeRule,
            ],
            'descripcion' => ['required', 'string', 'max:255'],
            'disponibilidad' => ['required', Rule::in(['disponible', 'no disponible'])],
        ]);
    }
}
