<?php

namespace App\Actions;

use App\Models\Solicitud;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransicionarEstadoSolicitud
{
    public function __invoke(Solicitud $solicitud, string $estadoNuevo): Solicitud
    {
        return DB::transaction(function () use ($solicitud, $estadoNuevo): Solicitud {
            Solicitud::query()->whereKey($solicitud->id)->lockForUpdate()->first();

            $solicitud->refresh();

            if (! $solicitud->puedeTransicionarA($estadoNuevo)) {
                throw ValidationException::withMessages([
                    'estado' => ['La transición de estado no está permitida.'],
                ]);
            }

            $solicitud->update([
                'estado' => $estadoNuevo,
            ]);

            return $solicitud->refresh();
        });
    }
}
