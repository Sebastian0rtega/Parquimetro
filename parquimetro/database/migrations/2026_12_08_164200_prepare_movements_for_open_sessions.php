<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estacionamientos', function (Blueprint $table) {
            $table->boolean('ocupado')->default(false);
        });

        Schema::table('movimientos', function (Blueprint $table) {
            $table->dateTime('fecha_hora_ingreso')->nullable();
            $table->dateTime('fecha_hora_salida')->nullable();
            $table->integer('tarifa_aplicada')->nullable();
        });

        DB::table('movimientos')
            ->orderBy('id')
            ->chunkById(100, function ($movimientos): void {
                foreach ($movimientos as $movimiento) {
                    $ingreso = Carbon::parse($movimiento->fecha.' '.$movimiento->hora_ingreso);
                    $salida = $movimiento->hora_salida === null
                        ? null
                        : Carbon::parse($movimiento->fecha.' '.$movimiento->hora_salida);

                    if ($salida !== null && $salida->lessThan($ingreso)) {
                        $salida->addDay();
                    }

                    DB::table('movimientos')
                        ->where('id', $movimiento->id)
                        ->update([
                            'fecha_hora_ingreso' => $ingreso,
                            'fecha_hora_salida' => $salida,
                        ]);
                }
            });

        DB::table('estacionamientos')
            ->whereIn(
                'id',
                DB::table('movimientos')
                    ->whereNull('fecha_hora_salida')
                    ->select('estacionamiento_id')
            )
            ->update(['ocupado' => true]);

        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropColumn(['fecha', 'hora_ingreso', 'hora_salida']);
            $table->integer('minutos_totales')->nullable()->change();
            $table->integer('monto_calculado')->nullable()->change();
        });
    }

    public function down(): void
    {
        $openMovementsExist = DB::table('movimientos')->whereNull('fecha_hora_salida')->exists();
        $overnightMovementsExist = DB::table('movimientos')
            ->whereRaw('DATE(fecha_hora_ingreso) <> DATE(fecha_hora_salida)')
            ->exists();

        if ($openMovementsExist || $overnightMovementsExist) {
            throw new RuntimeException(
                'Cannot roll back movement timestamps while open or overnight movements exist.'
            );
        }

        Schema::table('movimientos', function (Blueprint $table) {
            $table->date('fecha')->nullable();
            $table->time('hora_ingreso')->nullable();
            $table->time('hora_salida')->nullable();
        });

        DB::table('movimientos')
            ->orderBy('id')
            ->chunkById(100, function ($movimientos): void {
                foreach ($movimientos as $movimiento) {
                    $ingreso = Carbon::parse($movimiento->fecha_hora_ingreso);
                    $salida = $movimiento->fecha_hora_salida === null
                        ? null
                        : Carbon::parse($movimiento->fecha_hora_salida);

                    DB::table('movimientos')
                        ->where('id', $movimiento->id)
                        ->update([
                            'fecha' => $ingreso->toDateString(),
                            'hora_ingreso' => $ingreso->toTimeString(),
                            'hora_salida' => $salida?->toTimeString(),
                        ]);
                }
            });

        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropColumn(['fecha_hora_ingreso', 'fecha_hora_salida', 'tarifa_aplicada']);
            $table->date('fecha')->nullable(false)->change();
            $table->time('hora_ingreso')->nullable(false)->change();
            $table->integer('minutos_totales')->nullable(false)->change();
            $table->integer('monto_calculado')->nullable(false)->change();
        });

        Schema::table('estacionamientos', function (Blueprint $table) {
            $table->dropColumn('ocupado');
        });
    }
};
