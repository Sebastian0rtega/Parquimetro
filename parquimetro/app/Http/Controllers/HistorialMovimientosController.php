<?php

namespace App\Http\Controllers;

use App\Models\Movimientos;
use App\Models\Operadores;
use App\Models\Sectores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistorialMovimientosController extends Controller
{
    public function options(): JsonResponse
    {
        return response()->json([
            'sectores' => Sectores::query()
                ->with([
                    'ubicaciones' => fn ($query) => $query
                        ->select(['id', 'sector_id', 'nombre'])
                        ->orderBy('nombre'),
                ])
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'operadores' => Operadores::query()
                ->orderBy('nombre')
                ->get(['id', 'Rut', 'nombre']),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'desde' => ['nullable', 'required_with:hasta', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'required_with:desde', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'patente' => ['nullable', 'string', 'max:20'],
            'sector_id' => ['nullable', 'integer', 'exists:sectores,id'],
            'ubicacion_id' => ['nullable', 'integer', 'exists:ubicaciones,id'],
            'operador_id' => ['nullable', 'integer', 'exists:operadores,id'],
        ]);

        $query = Movimientos::query()->with([
            'estacionamiento.ubicacion.sector:id,nombre',
            'vehiculo:id,cliente_id,patente',
            'operador:id,Rut,nombre',
            'pago:id,movimiento_id,total,forma_pago,fecha_pago,estado',
        ]);

        if (! empty($validated['desde'])) {
            $query->whereDate('fecha_hora_ingreso', '>=', $validated['desde']);
        }

        if (! empty($validated['hasta'])) {
            $query->whereDate('fecha_hora_ingreso', '<=', $validated['hasta']);
        }

        if (! empty($validated['patente'])) {
            $patente = mb_strtoupper($validated['patente']);
            $query->whereHas('vehiculo', function ($vehicleQuery) use ($patente): void {
                $vehicleQuery->whereRaw('UPPER(patente) LIKE ?', ['%'.$patente.'%']);
            });
        }

        if (! empty($validated['sector_id'])) {
            $query->whereHas('estacionamiento.ubicacion', function ($locationQuery) use ($validated): void {
                $locationQuery->where('sector_id', $validated['sector_id']);
            });
        }

        if (! empty($validated['ubicacion_id'])) {
            $query->whereHas('estacionamiento', function ($spaceQuery) use ($validated): void {
                $spaceQuery->where('ubicacion_id', $validated['ubicacion_id']);
            });
        }

        if (! empty($validated['operador_id'])) {
            $query->where('operador_id', $validated['operador_id']);
        }

        $now = now();
        $movimientos = $query
            ->orderByDesc('fecha_hora_ingreso')
            ->get();

        $movimientos->each(function (Movimientos $movimiento) use ($now): void {
            if ($movimiento->minutos_totales !== null) {
                $minutos = (int) $movimiento->minutos_totales;
            } elseif ($movimiento->fecha_hora_ingreso !== null) {
                $minutosTranscurridos = $now->getTimestamp() - $movimiento->fecha_hora_ingreso->getTimestamp();
                $minutos = max(0, intdiv($minutosTranscurridos, 60));
            } else {
                $minutos = 0;
            }

            $movimiento->setAttribute('tiempo_minutos', $minutos);
        });

        return response()->json($movimientos);
    }
}
