<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UsuarioRequest extends FormRequest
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
                'username'=>'required|string',
                'name' => 'required|string|max:50',
                'email' => 'required|string|email|max:255|unique:users,username,'.$this->id,
                'password' => 'required|min:6|max:50',
            ];
        }else{
            return [
                'username' => 'required|string',
                'name' => 'required|max:50',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:6|max:50',
            ];
        }
    }
    public function messages(): array
    {
        return [
            'name.required' => 'El campo nombre es requerido',
            'email.unique' => 'El correo  que ingresó ya existe',
            'email.required' => 'El campo email es requerido',
            'password.required' => 'El campo password es requerido',
            'password.min' => 'El campo password debe tener 6 caracteres como mínimo',
        ];
    }
}
