<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InformesRecaudacionController extends Controller
{
    public function options(): JsonResponse
    {
        return response()->json([
            'operadores' => DB::table('operadores')
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'sectores' => DB::table('sectores')
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'ubicaciones' => DB::table('ubicaciones')
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'desde' => ['nullable', 'required_with:hasta', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'required_with:desde', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'operador_id' => ['nullable', 'integer', 'exists:operadores,id'],
            'sector_id' => ['nullable', 'integer', 'exists:sectores,id'],
            'ubicacion_id' => ['nullable', 'integer', 'exists:ubicaciones,id'],
            'agrupacion' => ['nullable', Rule::in(['operador', 'sector', 'ubicacion'])],
        ]);

        $agrupacion = $validated['agrupacion'] ?? 'operador';
        $grouping = match ($agrupacion) {
            'sector' => ['id' => 'sectores.id', 'nombre' => 'sectores.nombre', 'fallback' => 'Sin sector'],
            'ubicacion' => ['id' => 'ubicaciones.id', 'nombre' => 'ubicaciones.nombre', 'fallback' => 'Sin ubicación'],
            default => ['id' => 'operadores.id', 'nombre' => 'operadores.nombre', 'fallback' => 'Sin operador'],
        };

        $query = DB::table('pagos')
            ->join('movimientos', 'pagos.movimiento_id', '=', 'movimientos.id')
            ->leftJoin('operadores', 'movimientos.operador_id', '=', 'operadores.id')
            ->leftJoin('estacionamientos', 'movimientos.estacionamiento_id', '=', 'estacionamientos.id')
            ->leftJoin('ubicaciones', 'estacionamientos.ubicacion_id', '=', 'ubicaciones.id')
            ->leftJoin('sectores', 'ubicaciones.sector_id', '=', 'sectores.id')
            ->where('pagos.estado', 'pagado');

        if (! empty($validated['desde'])) {
            $query->whereDate('pagos.fecha_pago', '>=', $validated['desde']);
        }

        if (! empty($validated['hasta'])) {
            $query->whereDate('pagos.fecha_pago', '<=', $validated['hasta']);
        }

        if (! empty($validated['sector_id'])) {
            $query->where('sectores.id', $validated['sector_id']);
        }

        if (! empty($validated['operador_id'])) {
            $query->where('operadores.id', $validated['operador_id']);
        }

        if (! empty($validated['ubicacion_id'])) {
            $query->where('ubicaciones.id', $validated['ubicacion_id']);
        }

        $rows = $query
            ->selectRaw('COALESCE('.$grouping['id'].', 0) as id')
            ->selectRaw('COALESCE('.$grouping['nombre'].', ?) as nombre', [$grouping['fallback']])
            ->selectRaw('COUNT(pagos.id) as cantidad')
            ->selectRaw('COALESCE(SUM(pagos.total), 0) as recaudado')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN pagos.forma_pago = ? THEN pagos.total ELSE 0 END), 0) as efectivo',
                ['efectivo']
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN pagos.forma_pago = ? THEN pagos.total ELSE 0 END), 0) as credito',
                ['credito']
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN pagos.forma_pago = ? THEN pagos.total ELSE 0 END), 0) as debito',
                ['debito']
            )
            ->groupBy($grouping['id'], $grouping['nombre'])
            ->orderBy($grouping['nombre'])
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'nombre' => $row->nombre,
                'cantidad' => (int) $row->cantidad,
                'recaudado' => (int) $row->recaudado,
                'efectivo' => (int) $row->efectivo,
                'credito' => (int) $row->credito,
                'debito' => (int) $row->debito,
                'ticket_promedio' => (int) round($row->recaudado / $row->cantidad),
            ]);

        $cantidad = $rows->sum('cantidad');
        $recaudado = $rows->sum('recaudado');

        return response()->json([
            'agrupacion' => $agrupacion,
            'sectores' => DB::table('sectores')->orderBy('nombre')->get(['id', 'nombre']),
            'filas' => $rows,
            'totales' => [
                'cantidad' => $cantidad,
                'recaudado' => $recaudado,
                'efectivo' => $rows->sum('efectivo'),
                'credito' => $rows->sum('credito'),
                'debito' => $rows->sum('debito'),
                'ticket_promedio' => $cantidad > 0 ? (int) round($recaudado / $cantidad) : 0,
            ],
        ]);
    }
}
