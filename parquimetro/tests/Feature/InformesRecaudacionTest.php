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

class InformesRecaudacionTest extends AuthenticatedTestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    public function test_revenue_report_page_and_options_are_available(): void
    {
        $context = $this->createContext('Centro', 'Plaza', 'Ana');

        $this->get('/informes-recaudacion')
            ->assertOk()
            ->assertViewIs('welcome');

        $this->getJson('/informes-recaudacion/opciones')
            ->assertOk()
            ->assertJsonPath('operadores.0.id', $context['operator']->id)
            ->assertJsonPath('sectores.0.id', $context['sector']->id)
            ->assertJsonPath('ubicaciones.0.id', $context['location']->id);
    }

    public function test_operator_report_aggregates_paid_payments_with_filters(): void
    {
        $center = $this->createContext('Centro', 'Plaza', 'Ana');
        $north = $this->createContext('Norte', 'Costanera', 'Beto');
        $this->createPayment($center, 1000, 'efectivo', '2026-12-08');
        $this->createPayment($center, 2000, 'credito', '2026-12-08');
        $this->createPayment($center, 800, 'debito', '2026-12-07');
        $this->createPayment($center, 500, 'efectivo', '2026-12-08', 'sin pagar');
        $this->createPayment($north, 1200, 'debito', '2026-12-08');

        $this->getJson('/informes-recaudacion/datos?'.http_build_query([
            'desde' => '2026-12-08',
            'hasta' => '2026-12-08',
            'sector_id' => $center['sector']->id,
            'agrupacion' => 'operador',
        ]))
            ->assertOk()
            ->assertJsonPath('agrupacion', 'operador')
            ->assertJsonCount(1, 'filas')
            ->assertJsonPath('filas.0.id', $center['operator']->id)
            ->assertJsonPath('filas.0.nombre', 'Ana')
            ->assertJsonPath('filas.0.cantidad', 2)
            ->assertJsonPath('filas.0.recaudado', 3000)
            ->assertJsonPath('filas.0.efectivo', 1000)
            ->assertJsonPath('filas.0.credito', 2000)
            ->assertJsonPath('filas.0.debito', 0)
            ->assertJsonPath('filas.0.ticket_promedio', 1500)
            ->assertJsonPath('totales.ticket_promedio', 1500);
    }

    public function test_revenue_report_can_group_by_sector_and_location(): void
    {
        $center = $this->createContext('Centro', 'Plaza', 'Ana');
        $north = $this->createContext('Norte', 'Costanera', 'Beto');
        $this->createPayment($center, 1000, 'efectivo', '2026-12-08');
        $this->createPayment($center, 2000, 'credito', '2026-12-08');
        $this->createPayment($north, 1200, 'debito', '2026-12-08');

        $this->getJson('/informes-recaudacion/datos?desde=2026-12-08&hasta=2026-12-08&agrupacion=sector')
            ->assertOk()
            ->assertJsonPath('filas.0.nombre', 'Centro')
            ->assertJsonPath('filas.0.recaudado', 3000)
            ->assertJsonPath('filas.1.nombre', 'Norte')
            ->assertJsonPath('filas.1.recaudado', 1200);

        $this->getJson('/informes-recaudacion/datos?desde=2026-12-08&hasta=2026-12-08&agrupacion=ubicacion')
            ->assertOk()
            ->assertJsonPath('filas.0.nombre', 'Costanera')
            ->assertJsonPath('filas.0.recaudado', 1200)
            ->assertJsonPath('filas.1.nombre', 'Plaza')
            ->assertJsonPath('filas.1.recaudado', 3000);
    }

    public function test_each_grouping_can_be_filtered_by_its_own_dimension(): void
    {
        $center = $this->createContext('Centro', 'Plaza', 'Ana');
        $north = $this->createContext('Norte', 'Costanera', 'Beto');
        $this->createPayment($center, 1000, 'efectivo', '2026-12-08');
        $this->createPayment($north, 1200, 'debito', '2026-12-08');

        $this->getJson('/informes-recaudacion/datos?'.http_build_query([
            'desde' => '2026-12-08',
            'hasta' => '2026-12-08',
            'agrupacion' => 'operador',
            'operador_id' => $north['operator']->id,
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'filas')
            ->assertJsonPath('filas.0.nombre', 'Beto');

        $this->getJson('/informes-recaudacion/datos?'.http_build_query([
            'desde' => '2026-12-08',
            'hasta' => '2026-12-08',
            'agrupacion' => 'sector',
            'sector_id' => $center['sector']->id,
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'filas')
            ->assertJsonPath('filas.0.nombre', 'Centro');

        $this->getJson('/informes-recaudacion/datos?'.http_build_query([
            'desde' => '2026-12-08',
            'hasta' => '2026-12-08',
            'agrupacion' => 'ubicacion',
            'ubicacion_id' => $north['location']->id,
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'filas')
            ->assertJsonPath('filas.0.nombre', 'Costanera');
    }

    public function test_demo_payments_are_split_by_operator_sector_and_location(): void
    {
        $this->seed();
        $date = today()->toDateString();

        $this->getJson('/informes-recaudacion/datos?'.http_build_query([
            'desde' => $date,
            'hasta' => $date,
            'agrupacion' => 'operador',
        ]))
            ->assertOk()
            ->assertJsonCount(2, 'filas')
            ->assertJsonPath('filas.0.nombre', 'Operador Demo')
            ->assertJsonPath('filas.0.cantidad', 5)
            ->assertJsonPath('filas.0.recaudado', 111000)
            ->assertJsonPath('filas.1.nombre', 'Operador Norte Demo')
            ->assertJsonPath('filas.1.cantidad', 1)
            ->assertJsonPath('filas.1.recaudado', 18000);

        $this->getJson('/informes-recaudacion/datos?'.http_build_query([
            'desde' => $date,
            'hasta' => $date,
            'agrupacion' => 'sector',
        ]))
            ->assertOk()
            ->assertJsonCount(2, 'filas')
            ->assertJsonPath('filas.0.nombre', 'Centro de demostración')
            ->assertJsonPath('filas.1.nombre', 'Norte de demostración');

        $this->getJson('/informes-recaudacion/datos?'.http_build_query([
            'desde' => $date,
            'hasta' => $date,
            'agrupacion' => 'ubicacion',
        ]))
            ->assertOk()
            ->assertJsonCount(2, 'filas')
            ->assertJsonPath('filas.0.nombre', 'Paseo Demo')
            ->assertJsonPath('filas.1.nombre', 'Plaza Demo');
    }

    public function test_empty_revenue_report_returns_zero_totals(): void
    {
        $this->getJson('/informes-recaudacion/datos?desde=2026-12-08&hasta=2026-12-08')
            ->assertOk()
            ->assertJsonPath('filas', [])
            ->assertJsonPath('totales.cantidad', 0)
            ->assertJsonPath('totales.recaudado', 0)
            ->assertJsonPath('totales.ticket_promedio', 0);
    }

    private function createContext(string $sectorName, string $locationName, string $operatorName): array
    {
        $suffix = ++$this->counter;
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
            'codigo' => 'P-'.$suffix,
            'descripcion' => 'Parquímetro '.$locationName,
            'disponibilidad' => 'disponible',
        ]);
        $operator = Operadores::create([
            'Rut' => '11.111.111-'.$suffix,
            'nombre' => $operatorName,
            'estado' => 'activo',
        ]);

        return compact('sector', 'location', 'meter', 'operator');
    }

    private function createPayment(
        array $context,
        int $amount,
        string $form,
        string $paymentDate,
        string $status = 'pagado'
    ): void {
        $suffix = ++$this->counter;
        $client = Clientes::create([
            'rut' => '22.222.222-'.$suffix,
            'nombre' => 'Cliente '.$suffix,
            'telefono' => '+56912345678',
            'correo' => 'cliente'.$suffix.'@example.com',
            'estado' => 'activo',
        ]);
        $vehicle = Vehiculos::create([
            'cliente_id' => $client->id,
            'patente' => 'ABCD'.str_pad((string) $suffix, 2, '0', STR_PAD_LEFT),
            'tipo_vehiculo' => 'Automóvil',
            'estado' => 'activo',
        ]);
        $space = Estacionamientos::create([
            'ubicacion_id' => $context['location']->id,
            'codigo_espacio' => 'E-'.$suffix,
            'estado' => 'disponible',
            'ocupado' => false,
        ]);
        $entry = Carbon::parse($paymentDate)->subDay()->setTime(8, 0);
        $movement = Movimientos::create([
            'estacionamiento_id' => $space->id,
            'vehiculo_id' => $vehicle->id,
            'parquimetro_id' => $context['meter']->id,
            'operador_id' => $context['operator']->id,
            'fecha_hora_ingreso' => $entry,
            'fecha_hora_salida' => $entry->copy()->addMinutes(120),
            'minutos_totales' => 120,
            'tarifa_aplicada' => 30,
            'monto_calculado' => $amount,
        ]);

        Pagos::create([
            'movimiento_id' => $movement->id,
            'total' => $amount,
            'forma_pago' => $form,
            'fecha_pago' => $paymentDate,
            'estado' => $status,
        ]);
    }
}
