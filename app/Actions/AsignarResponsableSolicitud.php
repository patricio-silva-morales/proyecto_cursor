<?php

namespace App\Actions;

use App\Models\Responsable;
use App\Models\Solicitud;
use Illuminate\Validation\ValidationException;

class AsignarResponsableSolicitud
{
    public function __invoke(Solicitud $solicitud, Responsable $responsable): Solicitud
    {
        $solicitud->refresh();
        $responsable->refresh();

        if ($solicitud->estado === Solicitud::ESTADO_CERRADA) {
            throw ValidationException::withMessages([
                'responsable_id' => ['No se puede asignar una solicitud cerrada.'],
            ]);
        }

        if (! $responsable->activo) {
            throw ValidationException::withMessages([
                'responsable_id' => ['El responsable debe estar activo.'],
            ]);
        }

        if (
            ! in_array($solicitud->estado, [
                Solicitud::ESTADO_PENDIENTE,
                Solicitud::ESTADO_EN_PROCESO,
            ], true)
        ) {
            throw ValidationException::withMessages([
                'responsable_id' => ['La solicitud no admite asignación en su estado actual.'],
            ]);
        }

        if ($solicitud->responsable_id === $responsable->id) {
            return $solicitud->load(['unidad', 'responsable']);
        }

        $solicitud->update([
            'responsable_id' => $responsable->id,
        ]);

        return $solicitud->refresh()->load(['unidad', 'responsable']);
    }
}
