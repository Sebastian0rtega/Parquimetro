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

class MovimientosTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_movement_management_page_is_available(): void
    {
        $this->get('/movimientos')
            ->assertOk()
            ->assertViewIs('welcome');
    }

    public function test_movement_can_be_opened_and_only_one_can_be_open_per_space(): void
    {
        $records = $this->createMovementRecords();
        Carbon::setTestNow(Carbon::parse('2026-12-08 12:00:00'));

        $this->postJson('/movimientos', $this->movementData($records))
            ->assertCreated()
            ->assertJsonPath('tarifa_aplicada', 30)
            ->assertJsonPath('fecha_hora_salida', null)
            ->assertJsonPath('monto_calculado', null);

        $this->assertDatabaseHas('estacionamientos', [
            'id' => $records['space']->id,
            'ocupado' => true,
        ]);

        $this->postJson('/movimientos', $this->movementData($records))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estacionamiento_id']);

        $this->patchJson("/estacionamientos/{$records['space']->id}/estado", [
            'estado' => 'no disponible',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['estado']);
    }

    public function test_movement_requires_an_active_client_location_and_sector(): void
    {
        $records = $this->createMovementRecords();
        $records['location']->update(['disponibilidad' => 'no disponible']);

        $this->getJson('/movimientos/opciones')
            ->assertOk()
            ->assertJsonPath('estacionamientos', []);

        $this->postJson('/movimientos', $this->movementData($records))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estacionamiento_id']);

        $records['location']->update(['disponibilidad' => 'disponible']);
        $records['sector']->update(['disponibilidad' => 'no disponible']);

        $this->getJson('/movimientos/opciones')
            ->assertOk()
            ->assertJsonPath('estacionamientos', []);

        $this->postJson('/movimientos', $this->movementData($records))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estacionamiento_id']);

        $records['sector']->update(['disponibilidad' => 'disponible']);
        $records['client']->update(['estado' => 'inactivo']);

        $this->getJson('/movimientos/opciones')
            ->assertOk()
            ->assertJsonPath('vehiculos', []);

        $this->postJson('/movimientos', $this->movementData($records))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehiculo_id']);
    }

    public function test_space_cannot_be_reassigned_after_it_has_movement_history(): void
    {
        $records = $this->createMovementRecords();
        $this->createClosedMovement($records);
        $otherLocation = Ubicaciones::create([
            'sector_id' => $records['sector']->id,
            'nombre' => 'Otra ubicación',
            'tarifa' => 25,
            'disponibilidad' => 'disponible',
        ]);

        $this->putJson("/estacionamientos/{$records['space']->id}", [
            'ubicacion_id' => $otherLocation->id,
            'codigo_espacio' => $records['space']->codigo_espacio,
            'estado' => 'disponible',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['ubicacion_id']);
    }

    public function test_location_cannot_be_reassigned_to_another_sector_after_movement_history(): void
    {
        $records = $this->createMovementRecords();
        $this->createClosedMovement($records);
        $otherSector = Sectores::create([
            'nombre' => 'Otro sector',
            'tarifa_adicional' => 0,
            'signo' => '+',
            'disponibilidad' => 'disponible',
        ]);

        $this->putJson("/ubicaciones/{$records['location']->id}", [
            'sector_id' => $otherSector->id,
            'nombre' => $records['location']->nombre,
            'tarifa' => $records['location']->tarifa,
            'disponibilidad' => 'disponible',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['sector_id']);
    }

    public function test_closing_movement_supports_midnight_and_does_not_round_minutes_up(): void
    {
        $records = $this->createMovementRecords();
        Carbon::setTestNow(Carbon::parse('2026-12-08 23:59:30'));
        $opened = $this->postJson('/movimientos', $this->movementData($records))
            ->assertCreated();

        Carbon::setTestNow(Carbon::parse('2026-12-09 00:01:10'));

        $this->patchJson("/movimientos/{$opened->json('id')}/cerrar")
            ->assertOk()
            ->assertJsonPath('minutos_totales', 1)
            ->assertJsonPath('tarifa_aplicada', 30)
            ->assertJsonPath('monto_calculado', 30);

        $this->assertDatabaseHas('movimientos', [
            'id' => $opened->json('id'),
            'fecha_hora_salida' => '2026-12-09 00:01:10',
        ]);
        $this->assertDatabaseHas('estacionamientos', [
            'id' => $records['space']->id,
            'ocupado' => false,
        ]);
    }

    public function test_partial_minute_is_not_billed_as_a_full_minute(): void
    {
        $records = $this->createMovementRecords();
        Carbon::setTestNow(Carbon::parse('2026-12-08 12:00:00'));
        $opened = $this->postJson('/movimientos', $this->movementData($records))
            ->assertCreated();

        Carbon::setTestNow(Carbon::parse('2026-12-08 12:00:59'));

        $this->patchJson("/movimientos/{$opened->json('id')}/cerrar")
            ->assertOk()
            ->assertJsonPath('minutos_totales', 0)
            ->assertJsonPath('monto_calculado', 0);
    }

    public function test_movement_keeps_the_rate_that_was_set_at_entry(): void
    {
        $records = $this->createMovementRecords();
        Carbon::setTestNow(Carbon::parse('2026-12-08 12:00:00'));
        $opened = $this->postJson('/movimientos', $this->movementData($records))
            ->assertCreated();

        $records['location']->update(['tarifa' => 100]);
        $records['sector']->update(['tarifa_adicional' => 10]);
        Carbon::setTestNow(Carbon::parse('2026-12-08 12:01:00'));

        $this->patchJson("/movimientos/{$opened->json('id')}/cerrar")
            ->assertOk()
            ->assertJsonPath('tarifa_aplicada', 30)
            ->assertJsonPath('monto_calculado', 30);
    }

    public function test_negative_adjusted_rate_is_rejected_without_occupying_space(): void
    {
        $records = $this->createMovementRecords(20, 25, '-');

        $this->postJson('/movimientos', $this->movementData($records))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estacionamiento_id']);

        $this->assertDatabaseHas('estacionamientos', [
            'id' => $records['space']->id,
            'ocupado' => false,
        ]);
    }

    public function test_parking_meter_must_match_the_space_location(): void
    {
        $records = $this->createMovementRecords();
        $otherLocation = Ubicaciones::create([
            'sector_id' => $records['sector']->id,
            'nombre' => 'Otra ubicación',
            'tarifa' => 25,
            'disponibilidad' => 'disponible',
        ]);
        $otherMeter = Parquimetros::create([
            'ubicacion_id' => $otherLocation->id,
            'codigo' => 'P-02',
            'descripcion' => 'Parquímetro de otra ubicación',
            'disponibilidad' => 'disponible',
        ]);

        $this->postJson('/movimientos', [
            ...$this->movementData($records),
            'parquimetro_id' => $otherMeter->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['parquimetro_id']);
    }

    private function createMovementRecords(int $baseRate = 25, int $sectorAdjustment = 5, string $sign = '+'): array
    {
        $sector = Sectores::create([
            'nombre' => 'Centro',
            'tarifa_adicional' => $sectorAdjustment,
            'signo' => $sign,
            'disponibilidad' => 'disponible',
        ]);
        $location = Ubicaciones::create([
            'sector_id' => $sector->id,
            'nombre' => 'Plaza',
            'tarifa' => $baseRate,
            'disponibilidad' => 'disponible',
        ]);
        $space = Estacionamientos::create([
            'ubicacion_id' => $location->id,
            'codigo_espacio' => 'E-01',
            'estado' => 'disponible',
            'ocupado' => false,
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

        return compact('sector', 'location', 'space', 'meter', 'operator', 'client', 'vehicle');
    }

    private function movementData(array $records): array
    {
        return [
            'vehiculo_id' => $records['vehicle']->id,
            'estacionamiento_id' => $records['space']->id,
            'parquimetro_id' => $records['meter']->id,
            'operador_id' => $records['operator']->id,
        ];
    }

    private function createClosedMovement(array $records): Movimientos
    {
        return Movimientos::create([
            'estacionamiento_id' => $records['space']->id,
            'vehiculo_id' => $records['vehicle']->id,
            'parquimetro_id' => $records['meter']->id,
            'operador_id' => $records['operator']->id,
            'fecha_hora_ingreso' => '2026-12-08 10:00:00',
            'fecha_hora_salida' => '2026-12-08 10:05:00',
            'minutos_totales' => 5,
            'tarifa_aplicada' => 30,
            'monto_calculado' => 150,
        ]);
    }
}
