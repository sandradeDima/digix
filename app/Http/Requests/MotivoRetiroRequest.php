<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MotivoRetiroRequest extends FormRequest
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
        if($this->has('id'))
        {
            return [
              //  'codigo'=>'required|unique:mesas,codigo,'.$this->id,
                'descripcion' => 'required|max:250',
         
            ];
        }else{
            return [
                'descripcion' => 'required|max:200',
            ];
        }
       
    }
    public function messages(): array
    {
        return [
           
            'descripcion.required' => 'El campo descripcion es requerido',
         
        ];
    }
}
