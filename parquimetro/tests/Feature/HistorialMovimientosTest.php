<?php

namespace Tests\Feature;

use App\Models\Clientes;
use App\Models\Estacionamientos;
use App\Models\Movimientos;
use App\Models\Operadores;
use App\Models\Pagos;
use App\Models\Parquimetros;
use App\Models\Sectores;
use App\Models\Ubicaciones;
use App\Models\Vehiculos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HistorialMovimientosTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_movement_history_page_and_filter_options_are_available(): void
    {
        $records = $this->createMovementRecord(
            'Centro',
            'Plaza',
            'ABCD12',
            'Operador Uno',
            '2026-12-08 08:00:00',
            '2026-12-08 10:00:00',
            'efectivo'
        );

        $this->get('/historial-movimientos')
            ->assertOk()
            ->assertViewIs('welcome');

        $this->getJson('/historial-movimientos/opciones')
            ->assertOk()
            ->assertJsonPath('sectores.0.id', $records['sector']->id)
            ->assertJsonPath('sectores.0.ubicaciones.0.id', $records['location']->id)
            ->assertJsonPath('operadores.0.id', $records['operator']->id);
    }

    public function test_history_filters_movements_and_returns_payment_and_duration_data(): void
    {
        $matching = $this->createMovementRecord(
            'Centro',
            'Plaza',
            'ABCD12',
            'Operador Centro',
            '2026-12-08 08:00:00',
            '2026-12-08 10:00:00',
            'efectivo'
        );
        $this->createMovementRecord(
            'Norte',
            'Costanera',
            'WXYZ99',
            'Operador Norte',
            '2026-12-07 08:00:00',
            '2026-12-07 10:00:00',
            'debito'
        );

        $this->getJson('/historial-movimientos/datos?'.http_build_query([
            'desde' => '2026-12-08',
            'hasta' => '2026-12-08',
            'patente' => 'BCD1',
            'sector_id' => $matching['sector']->id,
            'ubicacion_id' => $matching['location']->id,
            'operador_id' => $matching['operator']->id,
        ]))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.vehiculo.patente', 'ABCD12')
            ->assertJsonPath('0.operador.nombre', 'Operador Centro')
            ->assertJsonPath('0.pago.forma_pago', 'efectivo')
            ->assertJsonPath('0.tiempo_minutos', 120);
    }

    public function test_open_movements_show_the_elapsed_whole_minutes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 12:00:00'));
        $this->createMovementRecord(
            'Centro',
            'Plaza',
            'ABCD12',
            'Operador Uno',
            '2026-12-08 08:57:00',
            null,
            null
        );

        $this->getJson('/historial-movimientos/datos')
            ->assertOk()
            ->assertJsonPath('0.fecha_hora_salida', null)
            ->assertJsonPath('0.pago', null)
            ->assertJsonPath('0.tiempo_minutos', 183);
    }

    private function createMovementRecord(
        string $sectorName,
        string $locationName,
        string $plate,
        string $operatorName,
        string $entry,
        ?string $exit,
        ?string $paymentForm
    ): array {
        $suffix = Sectores::query()->count() + 1;
        $sector = Sectores::create([
            'nombre' => $sectorName,
            'tarifa_adicional' => 0,
            'signo' => '+',
            'disponibilidad' => 'disponible',
        ]);
        $location = Ubicaciones::create([
            'sector_id' => $sector->id,
            'nombre' => $locationName,
            'tarifa' => 30,
            'disponibilidad' => 'disponible',
        ]);
        $space = Estacionamientos::create([
            'ubicacion_id' => $location->id,
            'codigo_espacio' => 'E-'.$suffix,
            'estado' => 'disponible',
            'ocupado' => $exit === null,
        ]);
        $meter = Parquimetros::create([
            'ubicacion_id' => $location->id,
            'codigo' => 'P-'.$suffix,
            'descripcion' => 'Parquímetro '.$locationName,
            'disponibilidad' => 'disponible',
        ]);
        $operator = Operadores::create([
            'Rut' => '11.111.111-'.$suffix,
            'nombre' => $operatorName,
            'estado' => 'activo',
        ]);
        $client = Clientes::create([
            'rut' => '22.222.222-'.$suffix,
            'nombre' => 'Cliente '.$suffix,
            'telefono' => '+56912345678',
            'correo' => 'cliente'.$suffix.'@example.com',
            'estado' => 'activo',
        ]);
        $vehicle = Vehiculos::create([
            'cliente_id' => $client->id,
            'patente' => $plate,
            'tipo_vehiculo' => 'Automóvil',
            'estado' => 'activo',
        ]);
        $movement = Movimientos::create([
            'estacionamiento_id' => $space->id,
            'vehiculo_id' => $vehicle->id,
            'parquimetro_id' => $meter->id,
            'operador_id' => $operator->id,
            'fecha_hora_ingreso' => $entry,
            'fecha_hora_salida' => $exit,
            'minutos_totales' => $exit === null ? null : 120,
            'tarifa_aplicada' => 30,
            'monto_calculado' => $exit === null ? null : 3600,
        ]);

        if ($paymentForm !== null) {
            Pagos::create([
                'movimiento_id' => $movement->id,
                'total' => 3600,
                'forma_pago' => $paymentForm,
                'fecha_pago' => substr($exit, 0, 10),
                'estado' => 'pagado',
            ]);
        }

        return compact('sector', 'location', 'space', 'meter', 'operator', 'client', 'vehicle', 'movement');
    }
}
