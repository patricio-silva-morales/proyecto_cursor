<?php

namespace App\Http\Requests;

use App\Models\Responsable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class StoreResponsableRequest extends ResponsableFormRequest
{
    protected function prepareForValidation(): void
    {
        $nombre = $this->input('nombre');

        if (is_string($nombre)) {
            $this->merge([
                'nombre' => trim($nombre),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:'.Responsable::LONGITUD_NOMBRE],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $nombre = (string) $this->input('nombre');

            if ($nombre !== '' && trim($nombre) === '') {
                $validator->errors()->add('nombre', 'El nombre no puede quedar vacío.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.string' => 'El nombre debe ser texto.',
            'nombre.max' => 'El nombre no puede superar '.Responsable::LONGITUD_NOMBRE.' caracteres.',
        ];
    }
}
