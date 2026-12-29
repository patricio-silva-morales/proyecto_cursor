<?php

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

function crearUnidadParaResponsable(string $codigo = 'ADM-01', bool $activa = true): Unidad
{
    return Unidad::query()->create([
        'codigo' => $codigo,
        'nombre' => 'Mesa de entrada',
        'activa' => $activa,
    ]);
}

function payloadSolicitudParaResponsable(Unidad $unidad, array $extra = []): array
{
    return array_merge([
        'unidad_id' => $unidad->id,
        'tipo' => 'mantenimiento',
        'titulo' => 'Cambio de luminaria',
        'descripcion' => 'Reemplazar tubo del pasillo',
    ], $extra);
}

it('A1 creates an active responsable with 201 and lists it', function () {
    $this->postJson('/api/responsables', [
        'nombre' => '  Responsable Demo  ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.nombre', 'Responsable Demo')
        ->assertJsonPath('data.activo', true)
        ->assertJsonStructure([
            'data' => ['id', 'nombre', 'activo'],
        ]);

    $this->getJson('/api/responsables?activo=activos')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'Responsable Demo')
        ->assertJsonPath('data.0.activo', true);
});

it('A2 rejects an empty or too long nombre with 422 and does not persist', function () {
    $this->postJson('/api/responsables', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->postJson('/api/responsables', ['nombre' => ''])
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

    $this->postJson('/api/responsables', [
        'nombre' => '  '.str_repeat('A', 101).'  ',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    $this->postJson('/api/responsables', ['nombre' => 12])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre']);

    expect(Responsable::query()->count())->toBe(0);
});

it('RC1 accepts a nombre of 100 characters after trim and allows duplicate names', function () {
    $nombre = str_repeat('N', 100);

    $this->postJson('/api/responsables', [
        'nombre' => '  '.$nombre.'  ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.nombre', $nombre);

    $this->postJson('/api/responsables', ['nombre' => 'Ana'])
        ->assertCreated();
    $this->postJson('/api/responsables', ['nombre' => 'Ana'])
        ->assertCreated();

    expect(Responsable::query()->where('nombre', 'Ana')->count())->toBe(2);
});

it('RC2 ignores activo on create and always stores an active responsable', function () {
    $this->postJson('/api/responsables', [
        'nombre' => 'Alta activa',
        'activo' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.activo', true);

    expect(Responsable::query()->first()?->activo)->toBeTrue();
});

it('A3 deactivates and reactivates without deleting the record or changing nombre', function () {
    $responsable = crearResponsableDemo('Conservado');

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $responsable->id)
        ->assertJsonPath('data.nombre', 'Conservado')
        ->assertJsonPath('data.activo', false);

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.activo', true)
        ->assertJsonPath('data.nombre', 'Conservado');

    expect(Responsable::query()->count())->toBe(1);
});

it('RV1 rejects an invalid activo on estado change with 422 and keeps the record', function () {
    $responsable = crearResponsableDemo();

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['activo']);

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => 'si',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['activo']);

    expect($responsable->fresh()?->activo)->toBeTrue();
});

it('RE1 returns 404 when updating estado for a missing responsable', function () {
    $this->patchJson('/api/responsables/999/estado', ['activo' => false])
        ->assertNotFound()
        ->assertJsonPath('message', 'Responsable no encontrado.');
});

it('RL0 lists responsables with data and meta defaults', function () {
    $this->getJson('/api/responsables')
        ->assertOk()
        ->assertExactJson([
            'data' => [],
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 10,
                'total' => 0,
            ],
        ]);
});

it('RL1 returns 422 for invalid responsables list parameters', function () {
    $this->getJson('/api/responsables?activo=otro')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Los datos enviados no son válidos.')
        ->assertJsonValidationErrors(['activo']);

    $this->getJson('/api/responsables?page=0')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['page']);

    $this->getJson('/api/responsables?page=abc')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['page']);

    $this->getJson('/api/responsables?per_page=15')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page']);
});

it('RL2 searches responsables by nombre case insensitively and trims q', function () {
    crearResponsableDemo('María López');
    crearResponsableDemo('Carlos Pérez');

    $this->getJson('/api/responsables?q=mar%C3%ADa')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'María López');

    $this->getJson('/api/responsables?q=%20Carlos%20')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'Carlos Pérez');

    $this->getJson('/api/responsables?q=inexistente')
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0);
});

it('RL3 orders responsables by nombre and then id', function () {
    $bravo = crearResponsableDemo('Bravo');
    $alfaUno = crearResponsableDemo('Alfa');
    $alfaDos = crearResponsableDemo('Alfa');

    $this->getJson('/api/responsables')
        ->assertOk()
        ->assertJsonPath('data.0.id', $alfaUno->id)
        ->assertJsonPath('data.1.id', $alfaDos->id)
        ->assertJsonPath('data.2.id', $bravo->id);
});

it('RL4 filters by activo and paginates after the filter', function () {
    foreach (range(1, 11) as $numero) {
        crearResponsableDemo('Activo '.$numero, true);
    }
    crearResponsableDemo('Inactivo 1', false);
    crearResponsableDemo('Inactivo 2', false);

    $this->getJson('/api/responsables?activo=activos')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 11)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson('/api/responsables?activo=activos&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.current_page', 2);

    $this->getJson('/api/responsables?activo=inactivos')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 2);

    $this->getJson('/api/responsables?per_page=25')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 25)
        ->assertJsonCount(13, 'data');
});

it('RR1 does not edit nombre or delete a responsable with PUT or DELETE', function () {
    $responsable = crearResponsableDemo('Original');

    $this->putJson('/api/responsables/'.$responsable->id, [
        'nombre' => 'Cambiado',
    ]);
    $this->deleteJson('/api/responsables/'.$responsable->id);

    expect(Responsable::query()->count())->toBe(1)
        ->and($responsable->fresh()?->nombre)->toBe('Original');
});

it('A4 assigns an active responsable and keeps listado and detalle aligned', function () {
    $unidad = crearUnidadParaResponsable();
    $responsable = crearResponsableDemo('Asignable');
    $solicitudId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad))
        ->json('data.id');

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => $responsable->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.responsable.id', $responsable->id)
        ->assertJsonPath('data.responsable.nombre', 'Asignable')
        ->assertJsonPath('data.responsable.activo', true)
        ->assertJsonPath('data.estado', 'pendiente');

    $this->getJson('/api/solicitudes/'.$solicitudId)
        ->assertOk()
        ->assertJsonPath('data.responsable.id', $responsable->id);

    $this->getJson('/api/solicitudes')
        ->assertOk()
        ->assertJsonPath('data.0.responsable.id', $responsable->id);
});

it('A5 rejects assignment to an inactive responsable without persisting changes', function () {
    $unidad = crearUnidadParaResponsable();
    $activo = crearResponsableDemo('Activo');
    $inactivo = crearResponsableDemo('Inactivo', false);
    $solicitudId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad))
        ->json('data.id');

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => $activo->id,
    ])->assertOk();

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => $inactivo->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable_id']);

    expect(Solicitud::query()->find($solicitudId)?->responsable_id)->toBe($activo->id);
});

it('A6 rejects assignment on a closed solicitud without changing data', function () {
    $unidad = crearUnidadParaResponsable();
    $responsable = crearResponsableDemo();
    $solicitudId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad))
        ->json('data.id');

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/estado', ['estado' => 'en_proceso'])->assertOk();
    $this->patchJson('/api/solicitudes/'.$solicitudId.'/estado', ['estado' => 'cerrada'])->assertOk();

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => $responsable->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable_id'])
        ->assertJsonPath(
            'errors.responsable_id.0',
            'No se puede asignar una solicitud cerrada.',
        );

    $this->getJson('/api/solicitudes/'.$solicitudId)
        ->assertOk()
        ->assertJsonPath('data.estado', 'cerrada')
        ->assertJsonPath('data.responsable', null);

    expect(Solicitud::query()->find($solicitudId)?->responsable_id)->toBeNull();
});

it('A7 reassigns without changing estado or other solicitud fields', function () {
    $unidad = crearUnidadParaResponsable();
    $primero = crearResponsableDemo('Primero');
    $segundo = crearResponsableDemo('Segundo');
    $creada = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
        'titulo' => 'Titulo original',
    ]))->json('data');

    $this->patchJson('/api/solicitudes/'.$creada['id'].'/estado', ['estado' => 'en_proceso'])->assertOk();
    $this->patchJson('/api/solicitudes/'.$creada['id'].'/responsable', [
        'responsable_id' => $primero->id,
    ])->assertOk();

    $this->patchJson('/api/solicitudes/'.$creada['id'].'/responsable', [
        'responsable_id' => $segundo->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.responsable.id', $segundo->id)
        ->assertJsonPath('data.estado', 'en_proceso')
        ->assertJsonPath('data.titulo', 'Titulo original')
        ->assertJsonPath('data.folio', $creada['folio'])
        ->assertJsonPath('data.unidad_id', $unidad->id);
});

it('RA1 assigns on pendiente and on en_proceso and is idempotent for the same active responsable', function () {
    $unidad = crearUnidadParaResponsable();
    $responsable = crearResponsableDemo();
    $pendiente = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
        'titulo' => 'Pendiente',
    ]))->json('data.id');
    $enProceso = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
        'titulo' => 'En proceso',
    ]))->json('data.id');

    $this->patchJson('/api/solicitudes/'.$enProceso.'/estado', ['estado' => 'en_proceso'])->assertOk();

    $this->patchJson('/api/solicitudes/'.$pendiente.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk()->assertJsonPath('data.estado', 'pendiente');

    $this->patchJson('/api/solicitudes/'.$enProceso.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk()->assertJsonPath('data.estado', 'en_proceso');

    $this->patchJson('/api/solicitudes/'.$pendiente.'/responsable', [
        'responsable_id' => $responsable->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.responsable.id', $responsable->id)
        ->assertJsonPath('data.estado', 'pendiente');
});

it('RA2 rejects missing, non integer or null responsable_id without persisting', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitudId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad))
        ->json('data.id');

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable_id']);

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => 'abc',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable_id']);

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => null,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable_id']);

    expect(Solicitud::query()->find($solicitudId)?->responsable_id)->toBeNull();
});

it('RA2b returns 404 when assigning a responsable that does not exist', function () {
    $unidad = crearUnidadParaResponsable();
    $solicitudId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad))
        ->json('data.id');

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => 999,
    ])->assertNotFound();

    expect(Solicitud::query()->find($solicitudId)?->responsable_id)->toBeNull();
});

it('RA3 returns 404 when assigning a missing solicitud', function () {
    $responsable = crearResponsableDemo();

    $this->patchJson('/api/solicitudes/999/responsable', [
        'responsable_id' => $responsable->id,
    ])
        ->assertNotFound()
        ->assertJsonPath('message', 'Solicitud no encontrada.');
});

it('RA4 does not unassign a responsable by sending null after a valid assignment', function () {
    $unidad = crearUnidadParaResponsable();
    $responsable = crearResponsableDemo();
    $solicitudId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad))
        ->json('data.id');

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => null,
    ])->assertUnprocessable();

    expect(Solicitud::query()->find($solicitudId)?->responsable_id)->toBe($responsable->id);
});

it('RI16 keeps solicitud assignments after deactivating the responsable', function () {
    $unidad = crearUnidadParaResponsable();
    $responsable = crearResponsableDemo('Asignado');
    $solicitudId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad))
        ->json('data.id');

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

    $this->getJson('/api/solicitudes')
        ->assertOk()
        ->assertJsonPath('data.0.responsable.id', $responsable->id)
        ->assertJsonPath('data.0.responsable.activo', false);

    expect(Solicitud::query()->find($solicitudId)?->responsable_id)
        ->toBe($responsable->id);
});

it('A9 combines estado and responsable filters before paginating', function () {
    $unidad = crearUnidadParaResponsable();
    $ana = crearResponsableDemo('Ana');
    $luis = crearResponsableDemo('Luis');

    foreach (range(1, 11) as $numero) {
        $id = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
            'titulo' => 'Ana pendiente '.$numero,
        ]))->json('data.id');
        $this->patchJson('/api/solicitudes/'.$id.'/responsable', [
            'responsable_id' => $ana->id,
        ])->assertOk();
    }

    $enProceso = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
        'titulo' => 'Ana en proceso',
    ]))->json('data.id');
    $this->patchJson('/api/solicitudes/'.$enProceso.'/estado', ['estado' => 'en_proceso'])->assertOk();
    $this->patchJson('/api/solicitudes/'.$enProceso.'/responsable', [
        'responsable_id' => $ana->id,
    ])->assertOk();

    $otra = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
        'titulo' => 'Luis pendiente',
    ]))->json('data.id');
    $this->patchJson('/api/solicitudes/'.$otra.'/responsable', [
        'responsable_id' => $luis->id,
    ])->assertOk();

    $this->getJson('/api/solicitudes?estado=pendiente&responsable='.$ana->id)
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 11)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson('/api/solicitudes?estado=pendiente&responsable='.$ana->id.'&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.estado', 'pendiente')
        ->assertJsonPath('data.0.responsable.id', $ana->id);

    $this->getJson('/api/solicitudes?responsable=sin_asignar')
        ->assertOk()
        ->assertJsonPath('meta.total', 0);
});

it('A10 lists solicitudes assigned to an inactive responsable', function () {
    $unidad = crearUnidadParaResponsable();
    $responsable = crearResponsableDemo('Histórico');
    $solicitudId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad))
        ->json('data.id');

    $this->patchJson('/api/solicitudes/'.$solicitudId.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertOk();
    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => false,
    ])->assertOk();

    $this->getJson('/api/solicitudes?responsable='.$responsable->id)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $solicitudId)
        ->assertJsonPath('data.0.responsable.activo', false)
        ->assertJsonPath('meta.total', 1);
});

it('RF1 rejects an invalid responsable filter with 422', function () {
    $this->getJson('/api/solicitudes?responsable=otro')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable']);

    $this->getJson('/api/solicitudes?responsable=0')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable']);
});

it('RF1b rejects a filter by a responsable id that does not exist with 422', function () {
    $this->getJson('/api/solicitudes?responsable=999')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['responsable']);
});

it('RF2 returns 422 for invalid solicitud list parameters including estado page and per_page', function () {
    $this->getJson('/api/solicitudes?estado=otro')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Los datos enviados no son válidos.')
        ->assertJsonValidationErrors(['estado']);

    $this->getJson('/api/solicitudes?page=0')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['page']);

    $this->getJson('/api/solicitudes?per_page=15')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page']);
});

it('A12 rejects assignment when the solicitud was closed or the responsable deactivated before save', function () {
    $unidad = crearUnidadParaResponsable();
    $responsable = crearResponsableDemo('Tardío');
    $cerradaId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
        'titulo' => 'Se cierra antes',
    ]))->json('data.id');
    $abiertaId = $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
        'titulo' => 'Sigue abierta',
    ]))->json('data.id');

    $this->patchJson('/api/solicitudes/'.$cerradaId.'/estado', ['estado' => 'en_proceso'])->assertOk();
    $this->patchJson('/api/solicitudes/'.$cerradaId.'/estado', ['estado' => 'cerrada'])->assertOk();

    $this->patchJson('/api/solicitudes/'.$cerradaId.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertUnprocessable();

    $this->patchJson('/api/responsables/'.$responsable->id.'/estado', [
        'activo' => false,
    ])->assertOk();

    $this->patchJson('/api/solicitudes/'.$abiertaId.'/responsable', [
        'responsable_id' => $responsable->id,
    ])->assertUnprocessable();

    expect(Solicitud::query()->find($cerradaId)?->responsable_id)->toBeNull()
        ->and(Solicitud::query()->find($abiertaId)?->responsable_id)->toBeNull();
});

it('RC3 ignores responsable_id when creating a solicitud', function () {
    $unidad = crearUnidadParaResponsable();
    $responsable = crearResponsableDemo();

    $this->postJson('/api/solicitudes', payloadSolicitudParaResponsable($unidad, [
        'responsable_id' => $responsable->id,
    ]))
        ->assertCreated()
        ->assertJsonPath('data.responsable', null)
        ->assertJsonPath('data.estado', 'pendiente');

    expect(Solicitud::query()->first()?->responsable_id)->toBeNull();
});
