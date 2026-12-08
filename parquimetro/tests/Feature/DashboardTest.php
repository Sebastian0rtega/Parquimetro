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
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_page_is_available(): void
    {
        $this->get('/dashboard')
            ->assertOk()
            ->assertViewIs('welcome');
    }

    public function test_dashboard_summarizes_daily_payments_and_spaces_by_sector(): void
    {
        $center = $this->createLocation('Centro', 'Plaza', 2);
        $north = $this->createLocation('Norte', 'Costanera', 1);
        $center['spaces'][0]->update(['ocupado' => true]);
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

        $this->createMovementWithPayment($center['spaces'][0], $center['meter'], $operator, $vehicle, 150, 'efectivo', '2026-12-08');
        $this->createMovementWithPayment($center['spaces'][1], $center['meter'], $operator, $vehicle, 700, 'credito', '2026-12-08');
        $this->createMovementWithPayment($north['spaces'][0], $north['meter'], $operator, $vehicle, 400, 'debito', '2026-12-08');
        $this->createMovementWithPayment($center['spaces'][1], $center['meter'], $operator, $vehicle, 500, 'debito', '2026-12-07');
        $this->createMovementWithPayment($center['spaces'][1], $center['meter'], $operator, $vehicle, 900, 'efectivo', '2026-12-08', 'sin pagar');

        $this->getJson('/dashboard/datos?fecha=2026-12-08&sector_id='.$center['sector']->id)
            ->assertOk()
            ->assertJsonPath('fecha', '2026-12-08')
            ->assertJsonPath('espacios.total', 2)
            ->assertJsonPath('espacios.ocupados', 1)
            ->assertJsonPath('espacios.libres', 1)
            ->assertJsonPath('recaudacion.cantidad', 2)
            ->assertJsonPath('recaudacion.total', 850)
            ->assertJsonPath('recaudacion.efectivo', 150)
            ->assertJsonPath('recaudacion.tarjeta', 700);
    }

    private function createLocation(string $sectorName, string $locationName, int $spaceCount): array
    {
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
        $meter = Parquimetros::create([
            'ubicacion_id' => $location->id,
            'codigo' => 'P-'.$sector->id,
            'descripcion' => 'Parquímetro '.$locationName,
            'disponibilidad' => 'disponible',
        ]);
        $spaces = [];

        for ($index = 1; $index <= $spaceCount; $index++) {
            $spaces[] = Estacionamientos::create([
                'ubicacion_id' => $location->id,
                'codigo_espacio' => $locationName.'-'.$index,
                'estado' => 'disponible',
                'ocupado' => false,
            ]);
        }

        return compact('sector', 'location', 'meter', 'spaces');
    }

    private function createMovementWithPayment(
        Estacionamientos $space,
        Parquimetros $meter,
        Operadores $operator,
        Vehiculos $vehicle,
        int $amount,
        string $form,
        string $paymentDate,
        string $paymentStatus = 'pagado'
    ): void {
        $movement = Movimientos::create([
            'estacionamiento_id' => $space->id,
            'vehiculo_id' => $vehicle->id,
            'parquimetro_id' => $meter->id,
            'operador_id' => $operator->id,
            'fecha_hora_ingreso' => $paymentDate.' 10:00:00',
            'fecha_hora_salida' => $paymentDate.' 10:10:00',
            'minutos_totales' => 10,
            'tarifa_aplicada' => 30,
            'monto_calculado' => $amount,
        ]);

        Pagos::create([
            'movimiento_id' => $movement->id,
            'total' => $amount,
            'forma_pago' => $form,
            'fecha_pago' => $paymentDate,
            'estado' => $paymentStatus,
        ]);
    }
}
