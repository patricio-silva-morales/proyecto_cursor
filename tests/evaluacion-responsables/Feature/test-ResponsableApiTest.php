<?php

/**
 * Copia de referencia. Suite activa: tests/Feature/test-ResponsableApiTest.php
 */

use App\Models\Responsable;
use App\Models\Solicitud;
use App\Models\Unidad;

function crearResponsableDemo(string $nombre = 'Responsable Demo', bool $activo = true): Responsable
{
    return Responsable::query()->create([
        'nombre' => $nombre,
        'activo' => $activo,
    ]);
}

it('A1 creates an active responsable with 201 and lists it', function () {
    $this->postJson('/api/responsables', [
        'nombre' => '  Responsable Demo  ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.nombre', 'Responsable Demo')
        ->assertJsonPath('data.activo', true);

    $this->getJson('/api/responsables?activo=activos')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'Responsable Demo');
});

it('A2 rejects an empty or too long nombre with 422', function () {
    $this->postJson('/api/responsables', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->postJson('/api/responsables', ['nombre' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->postJson('/api/responsables', [
        'nombre' => str_repeat('A', 101),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    expect(Responsable::query()->count())->toBe(0);
});

it('A3 deactivates and reactivates without deleting the record', function () {
    $responsable = crearResponsableDemo();

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.activo', false);

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.activo', true);

    expect(Responsable::query()->count())->toBe(1);
});

it('RL1 rejects invalid responsables list parameters with 422', function () {
    $this->getJson('/api/responsables?activo=otro')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Los datos enviados no son válidos.')
        ->assertJsonValidationErrors(['activo']);

    $this->getJson('/api/responsables?per_page=15')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page']);
});

it('RL2 searches responsables by nombre case insensitively', function () {
    crearResponsableDemo('María López');
    crearResponsableDemo('Carlos Pérez');

    $this->getJson('/api/responsables?q=mar%C3%ADa')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'María López');
});

it('RL3 orders responsables by nombre and id', function () {
    crearResponsableDemo('Bravo', true);
    crearResponsableDemo('Alfa', true);

    $this->getJson('/api/responsables')
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'Alfa')
        ->assertJsonPath('data.1.nombre', 'Bravo');
});

it('RE1 returns 404 when updating estado for a missing responsable', function () {
    $this->patchJson('/api/responsables/999/estado', ['activo' => false])
        ->assertNotFound()
        ->assertJsonPath('message', 'Responsable no encontrado.');
});

it('RI16 keeps solicitud assignments after deactivating the responsable', function () {
    $unidad = Unidad::query()->create([
        'codigo' => 'ADM-01',
        'nombre' => 'Mesa',
        'activa' => true,
    ]);
    $responsable = crearResponsableDemo('Asignado');
    $solicitudId = $this->postJson('/api/solicitudes', [
        'unidad_id' => $unidad->id,
        'tipo' => 'mantenimiento',
        'titulo' => 'Prueba',
        'descripcion' => 'Descripción',
    ])->json('data.id');

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => false,
    ])->assertOk();

    $this->getJson('/api/solicitudes/'.$solicitudId)
        ->assertOk()
        ->assertJsonPath('data.responsable.id', $responsable->id)
        ->assertJsonPath('data.responsable.activo', false);

    expect(Solicitud::query()->find($solicitudId)?->responsable_id)
        ->toBe($responsable->id);
});
