<?php

namespace Database\Seeders;

use App\Models\Clientes;
use App\Models\Estacionamientos;
use App\Models\Movimientos;
use App\Models\Operadores;
use App\Models\Pagos;
use App\Models\Parquimetros;
use App\Models\Sectores;
use App\Models\Ubicaciones;
use App\Models\Vehiculos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoParkingSeeder extends Seeder
{
    public function run(): void
    {
        $sector = Sectores::firstOrCreate(
            ['nombre' => 'Centro de demostración'],
            [
                'tarifa_adicional' => 100,
                'signo' => '+',
                'disponibilidad' => 'disponible',
            ]
        );

        $ubicacion = Ubicaciones::firstOrCreate(
            ['sector_id' => $sector->id, 'nombre' => 'Plaza Demo'],
            ['tarifa' => 500, 'disponibilidad' => 'disponible']
        );

        $parquimetro = Parquimetros::firstOrCreate(
            ['codigo' => 'PARQ-DEMO-01'],
            [
                'ubicacion_id' => $ubicacion->id,
                'descripcion' => 'Parquímetro de demostración',
                'disponibilidad' => 'disponible',
            ]
        );

        $operador = Operadores::firstOrCreate(
            ['rut_normalizado' => '111111111'],
            [
                'Rut' => '11.111.111-1',
                'nombre' => 'Operador Demo',
                'estado' => 'activo',
            ]
        );

        $sectorNorte = Sectores::firstOrCreate(
            ['nombre' => 'Norte de demostración'],
            [
                'tarifa_adicional' => 100,
                'signo' => '+',
                'disponibilidad' => 'disponible',
            ]
        );

        $ubicacionNorte = Ubicaciones::firstOrCreate(
            ['sector_id' => $sectorNorte->id, 'nombre' => 'Paseo Demo'],
            ['tarifa' => 500, 'disponibilidad' => 'disponible']
        );

        $parquimetroNorte = Parquimetros::firstOrCreate(
            ['codigo' => 'PARQ-DEMO-02'],
            [
                'ubicacion_id' => $ubicacionNorte->id,
                'descripcion' => 'Parquímetro norte de demostración',
                'disponibilidad' => 'disponible',
            ]
        );

        $operadorNorte = Operadores::firstOrCreate(
            ['rut_normalizado' => '100000008'],
            [
                'Rut' => '10.000.000-8',
                'nombre' => 'Operador Norte Demo',
                'estado' => 'activo',
            ]
        );

        $cliente = Clientes::firstOrCreate(
            ['rut_normalizado' => '123456785'],
            [
                'rut' => '12.345.678-5',
                'nombre' => 'Cliente Demo',
                'telefono' => '+56900000001',
                'correo' => 'cliente.demo@example.test',
                'estado' => 'activo',
            ]
        );

        $vehiculos = collect(['DEMO-01', 'DEMO-02', 'DEMO-03'])
            ->map(fn (string $patente): Vehiculos => Vehiculos::firstOrCreate(
                ['patente' => $patente],
                [
                    'cliente_id' => $cliente->id,
                    'tipo_vehiculo' => 'Automóvil',
                    'estado' => 'activo',
                ]
            ));

        $espacios = collect(['D-01', 'D-02', 'D-03'])
            ->map(fn (string $codigo): Estacionamientos => Estacionamientos::firstOrCreate(
                ['ubicacion_id' => $ubicacion->id, 'codigo_espacio' => $codigo],
                ['estado' => 'disponible', 'ocupado' => false]
            ));

        $espacioNorte = Estacionamientos::firstOrCreate(
            ['ubicacion_id' => $ubicacionNorte->id, 'codigo_espacio' => 'N-01'],
            ['estado' => 'disponible', 'ocupado' => false]
        );

        $inicioDia = today();
        $movimientosCerrados = [
            [
                'espacio' => $espacios[0],
                'vehiculo' => $vehiculos[0],
                'entrada' => $inicioDia->copy()->setTime(8, 0),
                'salida' => $inicioDia->copy()->setTime(8, 45),
                'minutos' => 45,
                'forma_pago' => 'efectivo',
            ],
            [
                'espacio' => $espacios[1],
                'vehiculo' => $vehiculos[1],
                'entrada' => $inicioDia->copy()->setTime(10, 0),
                'salida' => $inicioDia->copy()->setTime(10, 30),
                'minutos' => 30,
                'forma_pago' => 'debito',
            ],
            [
                'espacio' => $espacios[0],
                'vehiculo' => $vehiculos[0],
                'entrada' => $inicioDia->copy()->setTime(13, 0),
                'salida' => $inicioDia->copy()->setTime(13, 20),
                'minutos' => 20,
                'forma_pago' => 'efectivo',
            ],
            [
                'espacio' => $espacios[1],
                'vehiculo' => $vehiculos[1],
                'entrada' => $inicioDia->copy()->setTime(14, 0),
                'salida' => $inicioDia->copy()->setTime(14, 55),
                'minutos' => 55,
                'forma_pago' => 'credito',
            ],
            [
                'espacio' => $espacios[0],
                'vehiculo' => $vehiculos[0],
                'entrada' => $inicioDia->copy()->setTime(15, 30),
                'salida' => $inicioDia->copy()->setTime(16, 5),
                'minutos' => 35,
                'forma_pago' => 'debito',
            ],
            [
                'espacio' => $espacioNorte,
                'vehiculo' => $vehiculos[0],
                'entrada' => $inicioDia->copy()->setTime(17, 0),
                'salida' => $inicioDia->copy()->setTime(17, 30),
                'minutos' => 30,
                'forma_pago' => 'credito',
                'ubicacion' => $ubicacionNorte,
                'sector' => $sectorNorte,
                'parquimetro' => $parquimetroNorte,
                'operador' => $operadorNorte,
            ],
        ];

        foreach ($movimientosCerrados as $datos) {
            $ubicacionMovimiento = $datos['ubicacion'] ?? $ubicacion;
            $sectorMovimiento = $datos['sector'] ?? $sector;
            $parquimetroMovimiento = $datos['parquimetro'] ?? $parquimetro;
            $operadorMovimiento = $datos['operador'] ?? $operador;
            $tarifaAplicada = (int) $ubicacionMovimiento->tarifa + (int) $sectorMovimiento->tarifa_adicional;
            $movimiento = $this->firstOrCreateMovement(
                $datos['espacio'],
                $datos['vehiculo'],
                $parquimetroMovimiento,
                $operadorMovimiento,
                $datos['entrada'],
                [
                    'fecha_hora_salida' => $datos['salida'],
                    'minutos_totales' => $datos['minutos'],
                    'tarifa_aplicada' => $tarifaAplicada,
                    'monto_calculado' => $tarifaAplicada * $datos['minutos'],
                ]
            );

            if ($movimiento->fecha_hora_salida === null || $movimiento->monto_calculado === null) {
                continue;
            }

            Pagos::firstOrCreate(
                ['movimiento_id' => $movimiento->id],
                [
                    'total' => $movimiento->monto_calculado,
                    'forma_pago' => $datos['forma_pago'],
                    'fecha_pago' => $datos['salida']->toDateString(),
                    'estado' => 'pagado',
                ]
            );
        }

        $espacioAbierto = $espacios[2];
        $movimientoAbierto = Movimientos::query()
            ->where('estacionamiento_id', $espacioAbierto->id)
            ->whereNull('fecha_hora_salida')
            ->first();

        if ($movimientoAbierto === null) {
            $tarifaAplicada = (int) $ubicacion->tarifa + (int) $sector->tarifa_adicional;
            $movimientoAbierto = $this->firstOrCreateMovement(
                $espacioAbierto,
                $vehiculos[2],
                $parquimetro,
                $operador,
                $inicioDia->copy()->setTime(12, 0),
                [
                    'fecha_hora_salida' => null,
                    'minutos_totales' => null,
                    'tarifa_aplicada' => $tarifaAplicada,
                    'monto_calculado' => null,
                ]
            );
        }

        if ($movimientoAbierto->fecha_hora_salida === null) {
            $espacioAbierto->update(['ocupado' => true]);
        }
    }

    private function firstOrCreateMovement(
        Estacionamientos $espacio,
        Vehiculos $vehiculo,
        Parquimetros $parquimetro,
        Operadores $operador,
        Carbon $entrada,
        array $values
    ): Movimientos {
        return Movimientos::firstOrCreate(
            [
                'estacionamiento_id' => $espacio->id,
                'vehiculo_id' => $vehiculo->id,
                'parquimetro_id' => $parquimetro->id,
                'operador_id' => $operador->id,
                'fecha_hora_ingreso' => $entrada,
            ],
            $values
        );
    }
}
