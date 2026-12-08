<?php

namespace App\Http\Controllers;

use App\Models\Estacionamientos;
use App\Models\Pagos;
use App\Models\Sectores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'sector_id' => ['nullable', 'integer', 'exists:sectores,id'],
        ]);

        $fecha = $validated['fecha'] ?? today()->toDateString();
        $sectorId = $validated['sector_id'] ?? null;

        $espaciosQuery = Estacionamientos::query()
            ->where('estado', 'disponible')
            ->whereNotNull('ubicacion_id');
        $pagosQuery = Pagos::query()
            ->whereDate('fecha_pago', $fecha)
            ->where('estado', 'pagado');

        if ($sectorId !== null) {
            $espaciosQuery->whereHas('ubicacion', function ($query) use ($sectorId): void {
                $query->where('sector_id', $sectorId);
            });
            $pagosQuery->whereHas('movimiento.estacionamiento.ubicacion', function ($query) use ($sectorId): void {
                $query->where('sector_id', $sectorId);
            });
        }

        $espacios = $espaciosQuery
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN ocupado = 1 THEN 1 ELSE 0 END), 0) as ocupados')
            ->selectRaw('COALESCE(SUM(CASE WHEN ocupado = 0 THEN 1 ELSE 0 END), 0) as libres')
            ->first();

        $recaudacion = $pagosQuery
            ->selectRaw('COUNT(*) as cantidad')
            ->selectRaw('COALESCE(SUM(total), 0) as total')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN forma_pago = ? THEN total ELSE 0 END), 0) as efectivo',
                ['efectivo']
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN forma_pago IN (?, ?) THEN total ELSE 0 END), 0) as tarjeta',
                ['debito', 'credito']
            )
            ->first();

        return response()->json([
            'fecha' => $fecha,
            'sector_id' => $sectorId,
            'sectores' => Sectores::query()->orderBy('nombre')->get(['id', 'nombre']),
            'espacios' => [
                'total' => (int) $espacios->total,
                'ocupados' => (int) $espacios->ocupados,
                'libres' => (int) $espacios->libres,
            ],
            'recaudacion' => [
                'cantidad' => (int) $recaudacion->cantidad,
                'total' => (int) $recaudacion->total,
                'efectivo' => (int) $recaudacion->efectivo,
                'tarjeta' => (int) $recaudacion->tarjeta,
            ],
        ]);
    }
}
