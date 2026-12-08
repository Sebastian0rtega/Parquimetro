<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $clientRuts = $this->normalizedValues('clientes', 'rut');
        $operatorRuts = $this->normalizedValues('operadores', 'Rut');

        Schema::table('clientes', function (Blueprint $table): void {
            $table->string('rut_normalizado')->nullable();
        });
        Schema::table('operadores', function (Blueprint $table): void {
            $table->string('rut_normalizado')->nullable();
        });

        $this->backfill('clientes', $clientRuts);
        $this->backfill('operadores', $operatorRuts);

        Schema::table('clientes', function (Blueprint $table): void {
            $table->unique('rut_normalizado');
        });
        Schema::table('operadores', function (Blueprint $table): void {
            $table->unique('rut_normalizado');
        });
    }

    public function down(): void
    {
        Schema::table('operadores', function (Blueprint $table): void {
            $table->dropUnique(['rut_normalizado']);
            $table->dropColumn('rut_normalizado');
        });
        Schema::table('clientes', function (Blueprint $table): void {
            $table->dropUnique(['rut_normalizado']);
            $table->dropColumn('rut_normalizado');
        });
    }

    private function normalizedValues(string $table, string $column): array
    {
        $values = [];
        $seen = [];

        foreach (DB::table($table)->orderBy('id')->get(['id', $column]) as $row) {
            $normalized = strtoupper(str_replace(['.', '-'], '', trim((string) $row->{$column})));
            $normalized = $normalized === '' ? 'LEGACY-'.$row->id : $normalized;

            if (isset($seen[$normalized])) {
                throw new RuntimeException(
                    "Cannot add normalized RUT constraint: duplicate normalized values exist in {$table}. Resolve them before migrating."
                );
            }

            $seen[$normalized] = true;
            $values[$row->id] = $normalized;
        }

        return $values;
    }

    private function backfill(string $table, array $values): void
    {
        foreach ($values as $id => $normalized) {
            DB::table($table)->where('id', $id)->update([
                'rut_normalizado' => $normalized,
            ]);
        }
    }
};
