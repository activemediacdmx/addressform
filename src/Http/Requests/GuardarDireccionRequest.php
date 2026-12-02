<?php

declare(strict_types=1);

namespace AddressForm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarDireccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_asentamiento' => ['required', 'integer', 'exists:asentamiento,id'],
            'etiqueta' => ['nullable', 'string', 'max:60'],
            'es_principal' => ['nullable', 'boolean'],
            'calle' => ['required', 'string', 'max:150'],
            'numero_exterior' => ['required', 'string', 'max:20'],
            'numero_interior' => ['nullable', 'string', 'max:20'],
            'referencias' => ['nullable', 'string', 'max:1000'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_asentamiento.required' => 'Selecciona una colonia o asentamiento válido buscando primero el código postal.',
            'id_asentamiento.exists' => 'El asentamiento seleccionado no existe en el catálogo SEPOMEX.',
            'calle.required' => 'La calle es obligatoria.',
            'numero_exterior.required' => 'El número exterior es obligatorio.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'es_principal' => $this->boolean('es_principal'),
            'etiqueta' => is_string($this->input('etiqueta')) && trim($this->input('etiqueta')) !== ''
                ? trim($this->input('etiqueta'))
                : null,
            'numero_interior' => is_string($this->input('numero_interior')) && trim($this->input('numero_interior')) !== ''
                ? trim($this->input('numero_interior'))
                : null,
            'referencias' => is_string($this->input('referencias')) && trim($this->input('referencias')) !== ''
                ? trim($this->input('referencias'))
                : null,
        ]);
    }
}
