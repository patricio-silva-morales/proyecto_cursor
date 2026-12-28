<?php

namespace App\Http\Requests;

use App\Models\Responsable;
use App\Models\Solicitud;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class IndexSolicitudRequest extends SolicitudFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'responsable' => $this->input('responsable', 'todos'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'estado' => ['sometimes', 'string', Rule::in(['todas', ...Solicitud::estados()])],
            'responsable' => [
                'sometimes',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === 'todos' || $value === 'sin_asignar') {
                        return;
                    }

                    if (is_string($value) && ctype_digit($value) && (int) $value >= 1) {
                        if (! Responsable::query()->whereKey((int) $value)->exists()) {
                            $fail('El responsable no existe.');
                        }

                        return;
                    }

                    $fail('El filtro de responsable no es válido.');
                },
            ],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', Rule::in([10, 25, 50])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.in' => 'El estado debe ser todas, pendiente, en_proceso o cerrada.',
            'page.integer' => 'La página debe ser un entero.',
            'page.min' => 'La página debe ser mayor o igual que 1.',
            'per_page.integer' => 'La cantidad por página debe ser un entero.',
            'per_page.in' => 'La cantidad por página debe ser 10, 25 o 50.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errores = $validator->errors();

        if ($errores->has('responsable') && $errores->keys() === ['responsable']) {
            throw new HttpResponseException(response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors' => $errores,
            ], 422));
        }

        throw new HttpResponseException(response()->json([
            'message' => 'Listado no válido.',
        ], 404));
    }
}
