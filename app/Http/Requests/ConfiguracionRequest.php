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
          if($this->has('id'))
        {
            return [
              'monto_ficha_tope'=> 'required|integer|min:1'
         
            ];
        }
    }

     public function messages(): array
    {
        return [
           
            'monto_ficha_tope.required' => 'El campo monto es requerido',
            'monto_ficha_tope.min' => 'El campo monto debe ser mayor a cero',
         
        ];
    }
}
