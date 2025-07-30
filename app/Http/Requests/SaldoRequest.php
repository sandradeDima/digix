<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaldoRequest extends FormRequest
{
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
               'saldo' => 'required|integer|min:1',
                'tipo' => 'required|in:agregar,retiro',
                 'motivo_id' => 'required_if:tipo,retiro|nullable|integer|exists:motivo_retiro,id',
         
            ];
         
       
    }
    public function messages(): array
    {
        return [
           
            'saldo.required' => 'El campo saldo es requerido',
            'saldo.min' => 'El campo saldo debe ser entero mayor a cero',
            'motivo_id.required_if' => 'El campo motivo es obligatorio',
            
         
        ];
    }
}
