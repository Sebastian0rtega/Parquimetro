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

class PagosTest extends AuthenticatedTestCase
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

    public function test_payment_list_includes_open_movements(): void
    {
        $movement = $this->createMovement(closed: false);

        $this->getJson('/pagos/datos')
            ->assertOk()
            ->assertJsonPath('0.id', $movement->id)
            ->assertJsonPath('0.fecha_hora_salida', null)
            ->assertJsonPath('0.monto_calculado', null);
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

    public function test_payment_closes_open_movement_calculates_total_and_releases_space(): void
    {
        $movement = $this->createMovement(closed: false);
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:07:59'));

        $this->postJson('/pagos', [
            'movimiento_id' => $movement->id,
            'forma_pago' => 'efectivo',
        ])->assertCreated()
            ->assertJsonPath('total', 210)
            ->assertJsonPath('estado', 'pagado')
            ->assertJsonPath('movimiento.minutos_totales', 7)
            ->assertJsonPath('movimiento.monto_calculado', 210);

        $this->assertDatabaseHas('movimientos', [
            'id' => $movement->id,
            'fecha_hora_salida' => '2026-12-08 10:07:59',
            'minutos_totales' => 7,
            'monto_calculado' => 210,
        ]);
        $this->assertDatabaseHas('estacionamientos', [
            'id' => $movement->estacionamiento_id,
            'ocupado' => false,
        ]);
        $this->assertDatabaseHas('pagos', [
            'movimiento_id' => $movement->id,
            'total' => 210,
            'estado' => 'pagado',
        ]);
    }

    public function test_invalid_payment_does_not_close_open_movement(): void
    {
        $movement = $this->createMovement(closed: false);
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:07:59'));

        $this->postJson('/pagos', [
            'movimiento_id' => $movement->id,
            'forma_pago' => 'bitcoin',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['forma_pago']);

        $this->assertDatabaseHas('movimientos', [
            'id' => $movement->id,
            'fecha_hora_salida' => null,
            'monto_calculado' => null,
        ]);
        $this->assertDatabaseHas('estacionamientos', [
            'id' => $movement->estacionamiento_id,
            'ocupado' => true,
        ]);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_payment_does_not_round_partial_minutes_up(): void
    {
        $movement = $this->createMovement(closed: false);
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:59'));

        $this->postJson('/pagos', [
            'movimiento_id' => $movement->id,
            'forma_pago' => 'debito',
        ])->assertCreated()
            ->assertJsonPath('total', 0)
            ->assertJsonPath('movimiento.minutos_totales', 0);
    }

    public function test_payment_closure_uses_rate_saved_at_entry(): void
    {
        $movement = $this->createMovement(closed: false);
        $movement->estacionamiento->ubicacion->update(['tarifa' => 100]);
        $movement->estacionamiento->ubicacion->sector->update(['tarifa_adicional' => 10]);
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:01:00'));

        $this->postJson('/pagos', [
            'movimiento_id' => $movement->id,
            'forma_pago' => 'credito',
        ])->assertCreated()
            ->assertJsonPath('movimiento.tarifa_aplicada', 30)
            ->assertJsonPath('total', 30);
    }

    public function test_payment_closure_supports_midnight(): void
    {
        $movement = $this->createMovement(closed: false);
        $movement->update(['fecha_hora_ingreso' => '2026-12-08 23:59:30']);
        Carbon::setTestNow(Carbon::parse('2026-12-09 00:01:10'));

        $this->postJson('/pagos', [
            'movimiento_id' => $movement->id,
            'forma_pago' => 'debito',
        ])->assertCreated()
            ->assertJsonPath('movimiento.minutos_totales', 1)
            ->assertJsonPath('total', 30);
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
