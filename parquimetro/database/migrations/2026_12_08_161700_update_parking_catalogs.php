<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sectores', function (Blueprint $table) {
            $table->string('nombre')->nullable();
        });

        Schema::table('movimientos', function (Blueprint $table) {
            $table->foreignId('vehiculo_id')
                ->nullable()
                ->after('estacionamiento_id')
                ->constrained('vehiculos')
                ->cascadeOnDelete();
        });

        DB::table('movimientos')
            ->orderBy('id')
            ->chunkById(100, function ($movimientos): void {
                foreach ($movimientos as $movimiento) {
                    $vehiculoId = DB::table('estacionamientos')
                        ->where('id', $movimiento->estacionamiento_id)
                        ->value('vehiculo_id');

                    if ($vehiculoId !== null) {
                        DB::table('movimientos')
                            ->where('id', $movimiento->id)
                            ->update(['vehiculo_id' => $vehiculoId]);
                    }
                }
            });

        Schema::table('estacionamientos', function (Blueprint $table) {
            $table->foreignId('ubicacion_id')
                ->nullable()
                ->constrained('ubicaciones')
                ->cascadeOnDelete();
            $table->dropForeign(['vehiculo_id']);
            $table->dropColumn(['vehiculo_id', 'cantidad_disponible', 'cantidad_ocupada']);
            $table->unique(['ubicacion_id', 'codigo_espacio']);
        });

        Schema::table('parquimetros', function (Blueprint $table) {
            $table->unique('codigo');
        });

        Schema::table('ubicaciones', function (Blueprint $table) {
            $table->unique(['sector_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::table('ubicaciones', function (Blueprint $table) {
            $table->dropUnique(['sector_id', 'nombre']);
        });

        Schema::table('parquimetros', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
        });

        Schema::table('estacionamientos', function (Blueprint $table) {
            $table->dropUnique(['ubicacion_id', 'codigo_espacio']);
            $table->dropConstrainedForeignId('ubicacion_id');
            $table->foreignId('vehiculo_id')->nullable()->constrained('vehiculos')->cascadeOnDelete();
            $table->integer('cantidad_disponible')->nullable();
            $table->integer('cantidad_ocupada')->nullable();
        });

        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehiculo_id');
        });

        Schema::table('sectores', function (Blueprint $table) {
            $table->dropColumn('nombre');
        });
    }
};
