<?php

namespace Tests\Feature;

use App\Models\Estacionamientos;
use App\Models\Parquimetros;
use App\Models\Sectores;
use App\Models\Ubicaciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaestrosTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_management_page_is_available(): void
    {
        $this->get('/maestros')
            ->assertOk()
            ->assertViewIs('welcome');
    }

    public function test_catalog_records_can_be_created_with_their_parent_relationships(): void
    {
        $sector = $this->postJson('/sectores', [
            'nombre' => 'Centro',
            'tarifa_adicional' => 100,
            'signo' => '+',
            'disponibilidad' => 'disponible',
        ])->assertCreated()
            ->assertJsonPath('nombre', 'Centro')
            ->json();

        $ubicacion = $this->postJson('/ubicaciones', [
            'sector_id' => $sector['id'],
            'nombre' => 'Plaza',
            'tarifa' => 500,
            'disponibilidad' => 'disponible',
        ])->assertCreated()
            ->assertJsonPath('sector.nombre', 'Centro')
            ->json();

        $this->postJson('/parquimetros', [
            'ubicacion_id' => $ubicacion['id'],
            'codigo' => 'P-01',
            'descripcion' => 'Parquímetro plaza',
            'disponibilidad' => 'disponible',
        ])->assertCreated()
            ->assertJsonPath('codigo', 'P-01');

        $this->postJson('/estacionamientos', [
            'ubicacion_id' => $ubicacion['id'],
            'codigo_espacio' => 'E-01',
            'estado' => 'disponible',
        ])->assertCreated()
            ->assertJsonPath('ubicacion.nombre', 'Plaza');

        $this->assertDatabaseHas('estacionamientos', [
            'ubicacion_id' => $ubicacion['id'],
            'codigo_espacio' => 'E-01',
            'estado' => 'disponible',
        ]);
    }

    public function test_space_code_must_be_unique_within_its_location(): void
    {
        $sector = Sectores::create([
            'nombre' => 'Centro',
            'tarifa_adicional' => 0,
            'signo' => '+',
            'disponibilidad' => 'disponible',
        ]);
        $ubicacion = Ubicaciones::create([
            'sector_id' => $sector->id,
            'nombre' => 'Plaza',
            'tarifa' => 500,
            'disponibilidad' => 'disponible',
        ]);
        Estacionamientos::create([
            'ubicacion_id' => $ubicacion->id,
            'codigo_espacio' => 'E-01',
            'estado' => 'disponible',
        ]);

        $this->postJson('/estacionamientos', [
            'ubicacion_id' => $ubicacion->id,
            'codigo_espacio' => 'E-01',
            'estado' => 'disponible',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['codigo_espacio']);
    }

    public function test_catalog_items_can_be_deactivated_without_deleting_them(): void
    {
        $sector = Sectores::create([
            'nombre' => 'Centro',
            'tarifa_adicional' => 0,
            'signo' => '+',
            'disponibilidad' => 'disponible',
        ]);
        $ubicacion = Ubicaciones::create([
            'sector_id' => $sector->id,
            'nombre' => 'Plaza',
            'tarifa' => 500,
            'disponibilidad' => 'disponible',
        ]);
        $meter = Parquimetros::create([
            'ubicacion_id' => $ubicacion->id,
            'codigo' => 'P-01',
            'descripcion' => 'Parquímetro plaza',
            'disponibilidad' => 'disponible',
        ]);

        $this->patchJson("/parquimetros/{$meter->id}/disponibilidad", [
            'disponibilidad' => 'no disponible',
        ])->assertOk()
            ->assertJsonPath('disponibilidad', 'no disponible');

        $this->assertDatabaseHas('parquimetros', [
            'id' => $meter->id,
            'disponibilidad' => 'no disponible',
        ]);
    }

    public function test_catalog_items_can_be_updated(): void
    {
        $sector = Sectores::create([
            'nombre' => 'Centro',
            'tarifa_adicional' => 100,
            'signo' => '+',
            'disponibilidad' => 'disponible',
        ]);
        $ubicacion = Ubicaciones::create([
            'sector_id' => $sector->id,
            'nombre' => 'Plaza',
            'tarifa' => 500,
            'disponibilidad' => 'disponible',
        ]);
        $meter = Parquimetros::create([
            'ubicacion_id' => $ubicacion->id,
            'codigo' => 'P-01',
            'descripcion' => 'Parquímetro plaza',
            'disponibilidad' => 'disponible',
        ]);
        $space = Estacionamientos::create([
            'ubicacion_id' => $ubicacion->id,
            'codigo_espacio' => 'E-01',
            'estado' => 'disponible',
        ]);

        $this->putJson("/sectores/{$sector->id}", [
            'nombre' => 'Centro actualizado',
            'tarifa_adicional' => 150,
            'signo' => '-',
            'disponibilidad' => 'disponible',
        ])->assertOk()
            ->assertJsonPath('nombre', 'Centro actualizado');

        $this->putJson("/ubicaciones/{$ubicacion->id}", [
            'sector_id' => $sector->id,
            'nombre' => 'Plaza actualizada',
            'tarifa' => 600,
            'disponibilidad' => 'disponible',
        ])->assertOk()
            ->assertJsonPath('nombre', 'Plaza actualizada');

        $this->putJson("/parquimetros/{$meter->id}", [
            'ubicacion_id' => $ubicacion->id,
            'codigo' => 'P-02',
            'descripcion' => 'Parquímetro nuevo',
            'disponibilidad' => 'disponible',
        ])->assertOk()
            ->assertJsonPath('codigo', 'P-02');

        $this->putJson("/estacionamientos/{$space->id}", [
            'ubicacion_id' => $ubicacion->id,
            'codigo_espacio' => 'E-02',
            'estado' => 'disponible',
        ])->assertOk()
            ->assertJsonPath('codigo_espacio', 'E-02');
    }
}
