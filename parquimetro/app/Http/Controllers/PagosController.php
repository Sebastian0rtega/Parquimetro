<?php

namespace App\Http\Controllers;

use App\Models\Movimientos;
use App\Models\Pagos;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PagosController extends Controller
{
    public function data(): JsonResponse
    {
        $movimientos = Movimientos::query()
            ->whereNotNull('fecha_hora_salida')
            ->with([
                'vehiculo.cliente:id,rut,nombre',
                'estacionamiento.ubicacion.sector',
                'operador:id,Rut,nombre',
                'pago',
            ])
            ->orderByDesc('fecha_hora_salida')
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
                    ->lockForUpdate()
                    ->findOrFail($validated['movimiento_id']);

                if ($movimiento->fecha_hora_salida === null) {
                    throw ValidationException::withMessages([
                        'movimiento_id' => 'Solo se puede pagar un movimiento cerrado.',
                    ]);
                }

                if ($movimiento->monto_calculado === null || $movimiento->monto_calculado < 0) {
                    throw ValidationException::withMessages([
                        'movimiento_id' => 'El movimiento no tiene un monto válido para pagar.',
                    ]);
                }

                if ($movimiento->pago()->exists()) {
                    throw ValidationException::withMessages([
                        'movimiento_id' => 'Este movimiento ya tiene un pago registrado.',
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
