<?php

namespace App\Http\Controllers;

use App\Models\Movimientos;
use App\Models\Pagos;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PagosController extends Controller
{
    public function data(): JsonResponse
    {
        $movimientos = Movimientos::query()
            ->with([
                'vehiculo.cliente:id,rut,nombre',
                'estacionamiento.ubicacion.sector',
                'operador:id,Rut,nombre',
                'pago',
            ])
            ->orderByDesc('fecha_hora_ingreso')
            ->get();

        return response()->json($movimientos);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'movimiento_id' => ['required', 'integer', 'exists:movimientos,id'],
            'forma_pago' => ['required', Rule::in(['debito', 'credito', 'efectivo'])],
        ], [
            'forma_pago.required' => 'Selecciona la forma de pago.',
            'forma_pago.in' => 'La forma de pago seleccionada no es válida.',
        ]);

        try {
            $pago = DB::transaction(function () use ($validated): Pagos {
                $movimiento = Movimientos::query()
                    ->with('estacionamiento')
                    ->lockForUpdate()
                    ->findOrFail($validated['movimiento_id']);

                if ($movimiento->pago()->exists()) {
                    throw ValidationException::withMessages([
                        'movimiento_id' => 'Este movimiento ya tiene un pago registrado.',
                    ]);
                }

                if ($movimiento->fecha_hora_salida === null) {
                    if ($movimiento->tarifa_aplicada === null || $movimiento->tarifa_aplicada < 0) {
                        throw ValidationException::withMessages([
                            'movimiento_id' => 'El movimiento no tiene una tarifa válida guardada.',
                        ]);
                    }

                    $ingreso = Carbon::parse($movimiento->fecha_hora_ingreso);
                    $salida = now();
                    $segundosTranscurridos = $salida->getTimestamp() - $ingreso->getTimestamp();

                    if ($segundosTranscurridos < 0) {
                        throw ValidationException::withMessages([
                            'movimiento_id' => 'La hora de pago no puede ser anterior a la hora de ingreso.',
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
                }

                if ($movimiento->monto_calculado === null || $movimiento->monto_calculado < 0) {
                    throw ValidationException::withMessages([
                        'movimiento_id' => 'El movimiento no tiene un monto válido para pagar.',
                    ]);
                }

                return Pagos::create([
                    'movimiento_id' => $movimiento->id,
                    'total' => $movimiento->monto_calculado,
                    'forma_pago' => $validated['forma_pago'],
                    'fecha_pago' => now()->toDateString(),
                    'estado' => 'pagado',
                ]);
            });
        } catch (QueryException $exception) {
            if (Pagos::query()->where('movimiento_id', $validated['movimiento_id'])->exists()) {
                throw ValidationException::withMessages([
                    'movimiento_id' => 'Este movimiento ya tiene un pago registrado.',
                ]);
            }

            throw $exception;
        }

        return response()->json($pago->load('movimiento'), 201);
    }
}
