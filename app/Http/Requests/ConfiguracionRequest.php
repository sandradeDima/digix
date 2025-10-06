<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfiguracionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'monto_maximo' => 'required|integer|min:1',
            'url' => 'required',
        ];
    }

     public function messages(): array
    {
        return [

            'monto_maximo.required' => 'El campo monto máximo es requerido',
            'monto_maximo.min' => 'El campo monto máximo debe ser mayor a cero',
            'url.required' => 'El campo url es requerido',

        ];
    }
}
