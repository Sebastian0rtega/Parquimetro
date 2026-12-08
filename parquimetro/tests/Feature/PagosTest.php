<?php

namespace Tests\Feature;

use App\Models\Clientes;
use App\Models\Estacionamientos;
use App\Models\Movimientos;
use App\Models\Operadores;
use App\Models\Parquimetros;
use App\Models\Sectores;
use App\Models\Ubicaciones;
use App\Models\Vehiculos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PagosTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_payment_management_page_is_available(): void
    {
        $this->get('/pagos')
            ->assertOk()
            ->assertViewIs('welcome');
    }

    public function test_full_payment_uses_the_closed_movement_amount(): void
    {
        $movement = $this->createMovement();
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00'));

        $this->postJson('/pagos', [
            'movimiento_id' => $movement->id,
            'forma_pago' => 'debito',
            'total' => 1,
        ])->assertCreated()
            ->assertJsonPath('total', 150)
            ->assertJsonPath('forma_pago', 'debito')
            ->assertJsonPath('estado', 'pagado');

        $this->assertDatabaseHas('pagos', [
            'movimiento_id' => $movement->id,
            'total' => 150,
            'fecha_pago' => '2026-12-09 00:00:00',
            'estado' => 'pagado',
        ]);
    }

    public function test_open_movements_cannot_be_paid(): void
    {
        $movement = $this->createMovement(closed: false);

        $this->postJson('/pagos', [
            'movimiento_id' => $movement->id,
            'forma_pago' => 'efectivo',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['movimiento_id']);

        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_a_movement_cannot_receive_a_second_payment(): void
    {
        $movement = $this->createMovement();
        $payment = [
            'movimiento_id' => $movement->id,
            'forma_pago' => 'efectivo',
        ];

        $this->postJson('/pagos', $payment)->assertCreated();
        $this->postJson('/pagos', $payment)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['movimiento_id']);

        $this->assertDatabaseCount('pagos', 1);
    }

    private function createMovement(bool $closed = true): Movimientos
    {
        $sector = Sectores::create([
            'nombre' => 'Centro',
            'tarifa_adicional' => 5,
            'signo' => '+',
            'disponibilidad' => 'disponible',
        ]);
        $location = Ubicaciones::create([
            'sector_id' => $sector->id,
            'nombre' => 'Plaza',
            'tarifa' => 25,
            'disponibilidad' => 'disponible',
        ]);
        $space = Estacionamientos::create([
            'ubicacion_id' => $location->id,
            'codigo_espacio' => 'E-01',
            'estado' => 'disponible',
            'ocupado' => ! $closed,
        ]);
        $meter = Parquimetros::create([
            'ubicacion_id' => $location->id,
            'codigo' => 'P-01',
            'descripcion' => 'Parquímetro plaza',
            'disponibilidad' => 'disponible',
        ]);
        $operator = Operadores::create([
            'Rut' => '12.345.678-9',
            'nombre' => 'Operador Uno',
            'estado' => 'activo',
        ]);
        $client = Clientes::create([
            'rut' => '11.111.111-1',
            'nombre' => 'Cliente Uno',
            'telefono' => '+56912345678',
            'correo' => 'cliente@example.com',
            'estado' => 'activo',
        ]);
        $vehicle = Vehiculos::create([
            'cliente_id' => $client->id,
            'patente' => 'ABCD12',
            'tipo_vehiculo' => 'Automóvil',
            'estado' => 'activo',
        ]);

        return Movimientos::create([
            'estacionamiento_id' => $space->id,
            'vehiculo_id' => $vehicle->id,
            'parquimetro_id' => $meter->id,
            'operador_id' => $operator->id,
            'fecha_hora_ingreso' => '2026-12-08 10:00:00',
            'fecha_hora_salida' => $closed ? '2026-12-08 10:05:00' : null,
            'minutos_totales' => $closed ? 5 : null,
            'tarifa_aplicada' => 30,
            'monto_calculado' => $closed ? 150 : null,
        ]);
    }
}
