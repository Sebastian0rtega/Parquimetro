<?php

namespace Tests\Feature;

use App\Models\Operadores;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperadoresTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_management_page_is_available(): void
    {
        $this->get('/operadores')
            ->assertOk()
            ->assertViewIs('welcome');
    }

    public function test_operator_list_returns_saved_operators(): void
    {
        Operadores::create([
            'Rut' => '12.345.678-5',
            'nombre' => 'Ana Pérez',
            'estado' => 'activo',
        ]);

        $this->getJson('/operadores/datos')
            ->assertOk()
            ->assertJsonPath('0.Rut', '12.345.678-5')
            ->assertJsonPath('0.nombre', 'Ana Pérez');
    }

    public function test_operator_can_be_created_updated_and_deactivated(): void
    {
        $created = $this->postJson('/operadores', [
            'Rut' => '12.345.678-5',
            'nombre' => 'Ana Pérez',
            'estado' => 'activo',
        ])->assertCreated()
            ->assertJsonPath('nombre', 'Ana Pérez');

        $operatorId = $created->json('id');
        $this->assertDatabaseHas('operadores', [
            'id' => $operatorId,
            'rut_normalizado' => '123456785',
        ]);

        $this->putJson("/operadores/{$operatorId}", [
            'Rut' => '12.345.678-5',
            'nombre' => 'Ana María Pérez',
            'estado' => 'activo',
        ])->assertOk()
            ->assertJsonPath('nombre', 'Ana María Pérez');

        $this->patchJson("/operadores/{$operatorId}/estado", [
            'estado' => 'inactivo',
        ])->assertOk()
            ->assertJsonPath('estado', 'inactivo');

        $this->assertDatabaseHas('operadores', [
            'id' => $operatorId,
            'nombre' => 'Ana María Pérez',
            'estado' => 'inactivo',
        ]);
    }

    public function test_duplicate_rut_is_rejected(): void
    {
        Operadores::create([
            'Rut' => '12.345.678-5',
            'nombre' => 'Ana Pérez',
            'estado' => 'activo',
        ]);

        $this->postJson('/operadores', [
            'Rut' => '123456785',
            'nombre' => 'Otra persona',
            'estado' => 'activo',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['Rut']);
    }

    public function test_invalid_chilean_rut_is_rejected(): void
    {
        $this->postJson('/operadores', [
            'Rut' => '12.345.678-9',
            'nombre' => 'Ana Pérez',
            'estado' => 'activo',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['Rut']);
    }
}
