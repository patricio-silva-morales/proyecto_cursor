<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateSolicitudResponsableRequest extends SolicitudFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'responsable_id' => [
                'required',
                'integer',
                Rule::exists('responsables', 'id')->where('activo', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'responsable_id.required' => 'El responsable es obligatorio.',
            'responsable_id.integer' => 'El responsable debe ser un identificador numérico.',
            'responsable_id.exists' => 'El responsable no existe o no está activo.',
        ];
    }
}
