<?php

namespace App\Http\Controllers;

use App\Models\Estacionamientos;
use App\Models\Movimientos;
use App\Models\Operadores;
use App\Models\Parquimetros;
use App\Models\Vehiculos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovimientosController extends Controller
{
    public function data(): JsonResponse
    {
        $movimientos = Movimientos::query()
            ->with([
                'estacionamiento.ubicacion.sector',
                'vehiculo.cliente:id,rut,nombre',
                'parquimetro:id,ubicacion_id,codigo,descripcion',
                'operador:id,Rut,nombre',
            ])
            ->orderByDesc('fecha_hora_ingreso')
            ->get();

        return response()->json($movimientos);
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'vehiculos' => Vehiculos::query()
                ->where('estado', 'activo')
                ->whereHas('cliente', function ($query): void {
                    $query->where('estado', 'activo');
                })
                ->with('cliente:id,rut,nombre')
                ->orderBy('patente')
                ->get(['id', 'cliente_id', 'patente', 'tipo_vehiculo']),
            'estacionamientos' => Estacionamientos::query()
                ->where('estado', 'disponible')
                ->where('ocupado', false)
                ->whereNotNull('ubicacion_id')
                ->whereHas('ubicacion', function ($query): void {
                    $query->where('disponibilidad', 'disponible')
                        ->whereHas('sector', function ($sectorQuery): void {
                            $sectorQuery->where('disponibilidad', 'disponible');
                        });
                })
                ->with('ubicacion.sector:id,nombre')
                ->orderBy('codigo_espacio')
                ->get(['id', 'ubicacion_id', 'codigo_espacio']),
            'parquimetros' => Parquimetros::query()
                ->where('disponibilidad', 'disponible')
                ->whereHas('ubicacion', function ($query): void {
                    $query->where('disponibilidad', 'disponible')
                        ->whereHas('sector', function ($sectorQuery): void {
                            $sectorQuery->where('disponibilidad', 'disponible');
                        });
                })
                ->with('ubicacion:id,nombre,sector_id')
                ->orderBy('codigo')
                ->get(['id', 'ubicacion_id', 'codigo']),
            'operadores' => Operadores::query()
                ->where('estado', 'activo')
                ->orderBy('nombre')
                ->get(['id', 'Rut', 'nombre']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehiculo_id' => ['required', 'integer', 'exists:vehiculos,id'],
            'estacionamiento_id' => ['required', 'integer', 'exists:estacionamientos,id'],
            'parquimetro_id' => ['required', 'integer', 'exists:parquimetros,id'],
            'operador_id' => ['required', 'integer', 'exists:operadores,id'],
        ]);

        $movimiento = DB::transaction(function () use ($validated): Movimientos {
            $espacio = Estacionamientos::query()
                ->with('ubicacion.sector')
                ->findOrFail($validated['estacionamiento_id']);
            $vehiculo = Vehiculos::query()
                ->with('cliente')
                ->findOrFail($validated['vehiculo_id']);
            $parquimetro = Parquimetros::findOrFail($validated['parquimetro_id']);
            $operador = Operadores::findOrFail($validated['operador_id']);

            if ($vehiculo->estado !== 'activo') {
                throw ValidationException::withMessages([
                    'vehiculo_id' => 'El vehículo seleccionado está inactivo.',
                ]);
            }

            if ($vehiculo->cliente === null || $vehiculo->cliente->estado !== 'activo') {
                throw ValidationException::withMessages([
                    'vehiculo_id' => 'El cliente asociado al vehículo está inactivo.',
                ]);
            }

            if ($operador->estado !== 'activo') {
                throw ValidationException::withMessages([
                    'operador_id' => 'El operador seleccionado está inactivo.',
                ]);
            }

            if ($parquimetro->disponibilidad !== 'disponible') {
                throw ValidationException::withMessages([
                    'parquimetro_id' => 'El parquímetro seleccionado no está disponible.',
                ]);
            }

            if ($espacio->ubicacion?->disponibilidad !== 'disponible') {
                throw ValidationException::withMessages([
                    'estacionamiento_id' => 'La ubicación del espacio no está disponible.',
                ]);
            }

            if ($espacio->ubicacion->sector?->disponibilidad !== 'disponible') {
                throw ValidationException::withMessages([
                    'estacionamiento_id' => 'El sector del espacio no está disponible.',
                ]);
            }

            if (
                $espacio->ubicacion === null
                || (int) $parquimetro->ubicacion_id !== (int) $espacio->ubicacion_id
            ) {
                throw ValidationException::withMessages([
                    'parquimetro_id' => 'El parquímetro debe pertenecer a la misma ubicación del espacio.',
                ]);
            }

            if ($espacio->estado !== 'disponible' || $espacio->ocupado) {
                throw ValidationException::withMessages([
                    'estacionamiento_id' => 'El espacio no está disponible.',
                ]);
            }

            $tarifaBase = (int) $espacio->ubicacion->tarifa;
            $ajusteSector = (int) $espacio->ubicacion->sector->tarifa_adicional;
            $tarifaAplicada = $espacio->ubicacion->sector->signo === '+'
                ? $tarifaBase + $ajusteSector
                : $tarifaBase - $ajusteSector;

            if ($tarifaAplicada < 0) {
                throw ValidationException::withMessages([
                    'estacionamiento_id' => 'La tarifa ajustada de la ubicación no puede ser negativa.',
                ]);
            }

            $espacioReservado = Estacionamientos::query()
                ->whereKey($espacio->getKey())
                ->where('estado', 'disponible')
                ->where('ocupado', false)
                ->update(['ocupado' => true]);

            if ($espacioReservado !== 1) {
                throw ValidationException::withMessages([
                    'estacionamiento_id' => 'El espacio ya tiene un movimiento abierto.',
                ]);
            }

            return Movimientos::create([
                ...$validated,
                'fecha_hora_ingreso' => now(),
                'fecha_hora_salida' => null,
                'minutos_totales' => null,
                'tarifa_aplicada' => $tarifaAplicada,
                'monto_calculado' => null,
            ])->load([
                'estacionamiento.ubicacion.sector',
                'vehiculo.cliente:id,rut,nombre',
                'parquimetro:id,ubicacion_id,codigo,descripcion',
                'operador:id,Rut,nombre',
            ]);
        });

        return response()->json($movimiento, 201);
    }

    public function close(Movimientos $movimientos): JsonResponse
    {
        $cerrado = DB::transaction(function () use ($movimientos): Movimientos {
            $movimiento = Movimientos::query()
                ->with('estacionamiento')
                ->lockForUpdate()
                ->findOrFail($movimientos->getKey());

            if ($movimiento->fecha_hora_salida !== null) {
                throw ValidationException::withMessages([
                    'movimiento' => 'Este movimiento ya está cerrado.',
                ]);
            }

            if ($movimiento->tarifa_aplicada === null || $movimiento->tarifa_aplicada < 0) {
                throw ValidationException::withMessages([
                    'movimiento' => 'El movimiento no tiene una tarifa válida guardada.',
                ]);
            }

            $ingreso = Carbon::parse($movimiento->fecha_hora_ingreso);
            $salida = now();
            $segundosTranscurridos = $salida->getTimestamp() - $ingreso->getTimestamp();

            if ($segundosTranscurridos < 0) {
                throw ValidationException::withMessages([
                    'movimiento' => 'La hora de salida no puede ser anterior a la hora de ingreso.',
                ]);
            }

            $minutosCompletos = intdiv($segundosTranscurridos, 60);
            $monto = $minutosCompletos * $movimiento->tarifa_aplicada;

            $movimiento->update([
                'fecha_hora_salida' => $salida,
                'minutos_totales' => $minutosCompletos,
                'monto_calculado' => $monto,
            ]);

            $movimiento->estacionamiento?->update(['ocupado' => false]);

            return $movimiento->refresh()->load([
                'estacionamiento.ubicacion.sector',
                'vehiculo.cliente:id,rut,nombre',
                'parquimetro:id,ubicacion_id,codigo,descripcion',
                'operador:id,Rut,nombre',
            ]);
        });

        return response()->json($cerrado);
    }
}
