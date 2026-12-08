<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estacionamiento_id')->constrained('estacionamientos')->cascadeOnDelete();
            $table->foreignId('parquimetro_id')->constrained('parquimetros')->cascadeOnDelete();
            $table->foreignId('operador_id')->constrained('operadores')->cascadeOnDelete();
            $table->date("fecha");
            $table->time("hora_ingreso");
            $table->time("hora_salida")->nullable();
            $table->integer("minutos_totales");
            $table->integer("monto_calculado");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
