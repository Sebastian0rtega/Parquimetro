<?php

namespace Tests\Feature;

use App\Models\Clientes;
use App\Models\Vehiculos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientesVehiculosTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_and_vehicle_management_page_is_available(): void
    {
        $this->get('/clientes-vehiculos')
            ->assertOk()
            ->assertViewIs('welcome');
    }

    public function test_client_and_vehicle_can_be_created_with_their_relationship(): void
    {
        $client = $this->postJson('/clientes', [
            'rut' => '12.345.678-5',
            'nombre' => 'Ana Pérez',
            'telefono' => '+56912345678',
            'correo' => 'ana@example.com',
            'estado' => 'activo',
        ])->assertCreated()
            ->assertJsonPath('rut', '12.345.678-5')
            ->json();

        $this->assertDatabaseHas('clientes', [
            'id' => $client['id'],
            'rut_normalizado' => '123456785',
        ]);

        $this->postJson('/vehiculos', [
            'cliente_id' => $client['id'],
            'patente' => 'ABCD12',
            'tipo_vehiculo' => 'Automóvil',
            'estado' => 'activo',
        ])->assertCreated()
            ->assertJsonPath('cliente.nombre', 'Ana Pérez');

        $this->assertDatabaseHas('vehiculos', [
            'cliente_id' => $client['id'],
            'patente' => 'ABCD12',
            'estado' => 'activo',
        ]);
    }

    public function test_customer_rut_and_email_must_be_unique(): void
    {
        Clientes::create([
            'rut' => '12.345.678-5',
            'nombre' => 'Ana Pérez',
            'telefono' => '+56912345678',
            'correo' => 'ana@example.com',
            'estado' => 'activo',
        ]);

        $this->postJson('/clientes', [
            'rut' => '123456785',
            'nombre' => 'Otra persona',
            'telefono' => '+56987654321',
            'correo' => 'otra@example.com',
            'estado' => 'activo',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['rut']);

        $this->postJson('/clientes', [
            'rut' => '11.111.111-1',
            'nombre' => 'Otra persona',
            'telefono' => '+56987654321',
            'correo' => 'ana@example.com',
            'estado' => 'activo',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['correo']);
    }

    public function test_invalid_chilean_rut_is_rejected_for_clients(): void
    {
        $this->postJson('/clientes', [
            'rut' => '12.345.678-9',
            'nombre' => 'Ana Pérez',
            'telefono' => '+56912345678',
            'correo' => 'ana@example.com',
            'estado' => 'activo',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['rut']);
    }

    public function test_vehicle_plate_must_be_unique(): void
    {
        $client = Clientes::create([
            'rut' => '12.345.678-5',
            'nombre' => 'Ana Pérez',
            'telefono' => '+56912345678',
            'correo' => 'ana@example.com',
            'estado' => 'activo',
        ]);
        Vehiculos::create([
            'cliente_id' => $client->id,
            'patente' => 'ABCD12',
            'tipo_vehiculo' => 'Automóvil',
            'estado' => 'activo',
        ]);

        $this->postJson('/vehiculos', [
            'cliente_id' => $client->id,
            'patente' => 'ABCD12',
            'tipo_vehiculo' => 'Camioneta',
            'estado' => 'activo',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['patente']);
    }

    public function test_clients_and_vehicles_can_be_updated_and_inactivated(): void
    {
        $client = Clientes::create([
            'rut' => '12.345.678-5',
            'nombre' => 'Ana Pérez',
            'telefono' => '+56912345678',
            'correo' => 'ana@example.com',
            'estado' => 'activo',
        ]);
        $vehicle = Vehiculos::create([
            'cliente_id' => $client->id,
            'patente' => 'ABCD12',
            'tipo_vehiculo' => 'Automóvil',
            'estado' => 'activo',
        ]);

        $this->putJson("/clientes/{$client->id}", [
            'rut' => '12.345.678-5',
            'nombre' => 'Ana María Pérez',
            'telefono' => '+56912345678',
            'correo' => 'ana@example.com',
            'estado' => 'activo',
        ])->assertOk()
            ->assertJsonPath('nombre', 'Ana María Pérez');

        $this->putJson("/vehiculos/{$vehicle->id}", [
            'cliente_id' => $client->id,
            'patente' => 'ABCD12',
            'tipo_vehiculo' => 'Camioneta',
            'estado' => 'activo',
        ])->assertOk()
            ->assertJsonPath('tipo_vehiculo', 'Camioneta');

        $this->patchJson("/clientes/{$client->id}/estado", [
            'estado' => 'inactivo',
        ])->assertOk()
            ->assertJsonPath('estado', 'inactivo');

        $this->patchJson("/vehiculos/{$vehicle->id}/estado", [
            'estado' => 'inactivo',
        ])->assertOk()
            ->assertJsonPath('estado', 'inactivo');

        $this->assertDatabaseHas('clientes', [
            'id' => $client->id,
            'estado' => 'inactivo',
        ]);
        $this->assertDatabaseHas('vehiculos', [
            'id' => $vehicle->id,
            'estado' => 'inactivo',
        ]);
    }
}
