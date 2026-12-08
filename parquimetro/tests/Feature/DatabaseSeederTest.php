<?php

namespace Tests\Feature;

use App\Support\ChileanRut;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_related_data_and_can_run_repeatedly(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('sectores', 2);
        $this->assertDatabaseCount('ubicaciones', 2);
        $this->assertDatabaseCount('parquimetros', 2);
        $this->assertDatabaseCount('operadores', 2);
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('vehiculos', 3);
        $this->assertDatabaseCount('estacionamientos', 4);
        $this->assertDatabaseCount('movimientos', 7);
        $this->assertDatabaseCount('pagos', 6);
        $this->assertSame(6, DB::table('movimientos')->whereNotNull('fecha_hora_salida')->count());
        $this->assertSame(6, DB::table('pagos')->distinct()->count('movimiento_id'));
        $this->assertSame(
            0,
            DB::table('pagos')
                ->join('movimientos', 'pagos.movimiento_id', '=', 'movimientos.id')
                ->whereNull('movimientos.fecha_hora_salida')
                ->count()
        );

        $this->assertDatabaseHas('clientes', [
            'rut_normalizado' => '123456785',
            'correo' => 'cliente.demo@example.test',
        ]);
        $this->assertTrue(ChileanRut::isValid('12.345.678-5'));
        $this->assertDatabaseHas('operadores', [
            'rut_normalizado' => '111111111',
            'estado' => 'activo',
        ]);
        $this->assertTrue(ChileanRut::isValid('11.111.111-1'));
        $this->assertDatabaseHas('operadores', [
            'rut_normalizado' => '100000008',
            'nombre' => 'Operador Norte Demo',
        ]);
        $this->assertTrue(ChileanRut::isValid('10.000.000-8'));
        $this->assertDatabaseHas('sectores', ['nombre' => 'Norte de demostración']);
        $this->assertDatabaseHas('ubicaciones', ['nombre' => 'Paseo Demo']);
        $this->assertDatabaseHas('estacionamientos', [
            'codigo_espacio' => 'D-03',
            'ocupado' => true,
        ]);
        $this->assertDatabaseHas('pagos', [
            'total' => 12000,
            'forma_pago' => 'efectivo',
            'estado' => 'pagado',
        ]);
        $this->assertDatabaseHas('pagos', [
            'total' => 33000,
            'forma_pago' => 'credito',
            'estado' => 'pagado',
        ]);
        $this->assertDatabaseHas('pagos', [
            'total' => 21000,
            'forma_pago' => 'debito',
            'estado' => 'pagado',
        ]);
        $this->assertDatabaseHas('pagos', [
            'total' => 18000,
            'forma_pago' => 'credito',
            'estado' => 'pagado',
        ]);
    }
}
