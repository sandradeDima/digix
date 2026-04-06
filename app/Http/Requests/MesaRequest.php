<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MesaRequest extends FormRequest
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
              //  'codigo'=>'required|unique:mesas,codigo,'.$this->id,
                'descripcion' => 'required|max:50',
                'modalidad' => 'required|max:100',
                'max_jugadores' => 'required|numeric|max:100',
                'modo_juego' => 'nullable|in:manual,semi_automatica,automatica',
            ];
        }else{
            return [
              //  'codigo' => 'required|unique:mesas|max:100',
                'max_jugadores' => 'required|numeric|max:100',
                'modalidad' => 'required|max:100',
                'modo_juego' => 'nullable|in:manual,semi_automatica,automatica',
            ];
        }
       
    }
    public function messages(): array
    {
        return [
            //'codigo.required' => 'El campo código  es requerido',
            //'codigo.unique' => 'El código  que ingresó ya existe',
            'descripcion.required' => 'El campo descripcion es requerido',
            'modalidad.required' => 'El campo modalidad es requerido',
            'max_jugadores.required' => 'El campo max. jugadores  es requerido',
        ];
    }
}
