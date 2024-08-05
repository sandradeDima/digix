<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DispositivoRequest extends FormRequest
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
                'codigo_dispositivo'=>'required|unique:dispositivos,codigo_dispositivo,'.$this->id,
                'nombre' => 'required|max:50',
            ];
        }else{
            return [
                'codigo_dispositivo' => 'required|unique:dispositivos|max:100',
                'nombre' => 'required|max:50',
            ];
        }
       
    }
    public function messages(): array
    {
        return [
            'codigo_dispositivo.required' => 'El campo código dispositivo es requerido',
            'codigo_dispositivo.unique' => 'El código dispositivo que ingresó ya existe',
            'nombre.required' => 'El campo nombre es requerido',
        ];
    }
}
